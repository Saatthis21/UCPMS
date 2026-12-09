<?php

namespace App\Services;

use App\Models\LocalOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class LocalOrderSignature
{
    public const MAX_BYTES = 1048576;

    public static function allowed(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['kj', 'bendahari'], true);
    }

    public static function bytes(User $user): ?string
    {
        $path = $user->signature_path;
        if (!self::allowed($user) || !$path
            || !preg_match('#^electronic_signatures/' . (int) $user->getKey() . '/[a-f0-9-]+\.png$#D', $path)) {
            return null;
        }
        $disk = Storage::disk('local');
        if (!$disk->exists($path) || $disk->size($path) > self::MAX_BYTES) {
            return null;
        }
        return $disk->get($path);
    }

    public static function validPng(string $data): bool
    {
        if ($data === '' || strlen($data) > self::MAX_BYTES) {
            return false;
        }
        $image = @getimagesizefromstring($data);
        return is_array($image) && ($image[2] ?? null) === IMAGETYPE_PNG
            && $image[0] > 0 && $image[1] > 0
            && $image[0] <= 1800 && $image[1] <= 1000;
    }

    // Bind review confirmation to the exact current draft and saved signature bytes.
    private static function tokenFor(User $user, LocalOrder $lo, string $signature): ?string
    {
        $path = $lo->lo_file_path;
        if (!$path || $lo->lo_status !== 'Draft') {
            return null;
        }
        $disk = Storage::disk(LocalOrderDocument::disk($path));
        if (!$disk->exists($path)) {
            return null;
        }
        $draftBytes = $disk->get($path);
        if (!is_string($draftBytes) || $draftBytes === '') {
            return null;
        }
        $snapshot = $lo->document_details !== null
            ? json_encode([$lo->document_details, LocalOrderDocument::storedItems($lo)], JSON_THROW_ON_ERROR)
            : '';
        if ($lo->document_details === null && str_ends_with($path, '.draft.pdf')) {
            $metadata = substr($path, 0, -strlen('.draft.pdf')) . '.items.json';
            if ($disk->exists($metadata)) {
                $snapshot = $disk->get($metadata) ?? '';
            }
        }
        return hash('sha256', implode('|', [
            $user->getKey(), $lo->getKey(), $path, hash('sha256', $draftBytes),
            $user->signature_path, hash('sha256', $signature), hash('sha256', $snapshot),
        ]));
    }

    public static function token(User $user, LocalOrder $lo): ?string
    {
        $bytes = self::bytes($user);
        return $bytes !== null && self::validPng($bytes) ? self::tokenFor($user, $lo, $bytes) : null;
    }

    // Call inside the LO approval transaction after locking the eligible request and draft.
    public static function confirm(Request $request, User $actor, LocalOrder $lo): array
    {
        $user = User::whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
        abort_unless(self::allowed($user) && $user->role === $actor->role
            && (int) $user->ptj_id === (int) $actor->ptj_id, 403);
        $request->validate([
            'confirm_signature' => ['required', 'accepted'],
            'signature_token' => ['required', 'string', 'size:64'],
            'current_password' => ['required', 'current_password'],
        ]);
        // Verify the locked user's current password as well, in case it changed
        // concurrently after authentication loaded the account.
        if (!\Illuminate\Support\Facades\Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        $bytes = self::bytes($user);
        $token = $bytes !== null && self::validPng($bytes) ? self::tokenFor($user, $lo, $bytes) : null;
        if (!$token || !hash_equals($token, $request->input('signature_token'))) {
            throw ValidationException::withMessages([
                'signature_token' => 'The signature or draft changed or is unavailable. Review the LO again and register your signature if needed.',
            ]);
        }
        $now = now();
        return [
            'user_id' => (int) $user->getKey(),
            'name' => $user->user_name,
            'designation' => $user->role === 'kj' ? 'Ketua Jabatan' : 'Bendahari',
            'role' => $user->role,
            'date' => $now->format('d/m/Y H:i'),
            'signed_at' => $now->toIso8601String(),
            'signature_sha256' => hash('sha256', $bytes),
            'image' => 'data:image/png;base64,' . base64_encode($bytes),
        ];
    }

    // Persist metadata only, not the image or storage path. The PDF stores the exact applied image.
    public static function documentMetadata(array $authorization, string $pdf): array
    {
        unset($authorization['image']);
        $authorization['pdf_sha256'] = hash('sha256', $pdf);
        return $authorization;
    }
}
