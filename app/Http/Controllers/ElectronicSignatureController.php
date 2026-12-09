<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LocalOrderSignature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ElectronicSignatureController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_unless(LocalOrderSignature::allowed($user), 403);
        $bytes = LocalOrderSignature::bytes($user);
        abort_unless($bytes !== null && LocalOrderSignature::validPng($bytes), 404);
        return response($bytes, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(LocalOrderSignature::allowed($user), 403);
        $validator = Validator::make($request->all(), [
            'signature_mode' => ['required', 'in:upload,draw'],
            'signature_file' => ['required_if:signature_mode,upload', 'nullable', 'file', 'mimes:png', 'max:1024'],
            'drawn_signature' => ['required_if:signature_mode,draw', 'nullable', 'string', 'max:1398130'],
            'current_password' => ['required', 'current_password'],
        ]);
        if ($validator->fails()) {
            // Never put the image or password into old session input.
            return redirect()->route('profile.show')->withErrors($validator, 'signature');
        }
        $data = null;
        if ($request->input('signature_mode') === 'upload') {
            $data = file_get_contents($request->file('signature_file')->getRealPath());
        } else {
            $encoded = $request->input('drawn_signature');
            if (str_starts_with($encoded, 'data:image/png;base64,')) {
                $data = base64_decode(substr($encoded, strlen('data:image/png;base64,')), true);
            }
        }
        if (!is_string($data) || !LocalOrderSignature::validPng($data)) {
            return redirect()->route('profile.show')->withErrors([
                'signature_file' => 'Use a valid PNG image up to 1 MB and 1800 × 1000 pixels.',
            ], 'signature');
        }
        $path = 'electronic_signatures/' . $user->getKey() . '/' . Str::uuid() . '.png';
        $old = null;
        $disk = Storage::disk('local');
        try {
            DB::transaction(function () use ($user, $request, $data, $path, $disk, &$old) {
                $locked = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                abort_unless(LocalOrderSignature::allowed($locked), 403);
                if (!Hash::check($request->input('current_password'), $locked->password)) {
                    abort(403, 'Your password changed. Please sign in again.');
                }
                $old = $locked->signature_path;
                if (!$disk->put($path, $data)) {
                    throw new \RuntimeException('Unable to store the signature.');
                }
                $locked->signature_path = $path;
                $locked->save();
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        if ($old && $old !== $path && preg_match('#^electronic_signatures/' . (int) $user->getKey() . '/[a-f0-9-]+\.png$#D', $old)) {
            $disk->delete($old);
        }
        return redirect()->route('profile.show')->with('signature_success', 'Your electronic signature has been saved.');
    }
}
