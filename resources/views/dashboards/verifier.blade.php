
@extends('layouts.ucpms')

@section('title', 'PTJ Verifier Dashboard | UCPMS')

@section('page-style')

    /* =========================================================
       VERIFIER DASHBOARD - PAGE LAYOUT
    ========================================================= */

    .verifier-dashboard {
        max-width: 1200px;
        margin: 0 auto;
    }

    .verifier-heading {
        margin-bottom: 26px;
    }

    .verifier-heading h1 {
        color: var(--navy);
        font-size: 29px;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-bottom: 9px;
    }

    .verifier-heading p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
    }

    /* =========================================================
       MAIN DASHBOARD GRID
    ========================================================= */

    .verifier-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.65fr) minmax(280px, 1fr);
        gap: 20px;
        align-items: start;
    }

    .verifier-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 26px;
        box-shadow: var(--shadow);
    }

    .verifier-label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #e5f7f5;
        color: #087f8c;
        padding: 7px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .verifier-label-dot {
        height: 7px;
        width: 7px;
        border-radius: 50%;
        background: #087f8c;
    }

    /* =========================================================
       DEPARTMENT INFORMATION
    ========================================================= */

    .department-label {
        color: var(--muted);
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .department-name {
        color: var(--navy);
        font-size: 21px;
        font-weight: 800;
        line-height: 1.4;
    }

    .department-description {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.7;
        margin-top: 8px;
    }

    .verifier-divider {
        border: 0;
        border-top: 1px solid var(--border);
        margin: 25px 0;
    }

    /* =========================================================
       VERIFICATION WORKSPACE
    ========================================================= */

    .workspace-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .workspace-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #e5f7f5;
        color: #087f8c;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;
    }

    .workspace-icon svg {
        width: 22px;
        height: 22px;
    }

    .workspace-title {
        color: var(--navy);
        font-size: 17px;
        font-weight: 800;
        margin-bottom: 3px;
    }

    .workspace-subtitle {
        color: var(--muted);
        font-size: 12px;
    }

    .workspace-description {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.8;
        margin-top: 13px;
        margin-bottom: 22px;
    }

    /* =========================================================
       PRIMARY ACTION
    ========================================================= */

    .verification-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;

        background: #087f8c;
        color: #ffffff;

        border: 1px solid #087f8c;
        border-radius: 10px;

        padding: 12px 18px;

        font-size: 12px;
        font-weight: 700;

        transition: 0.2s ease;
        text-decoration: none;
    }

    .verification-action:hover {
        background: #086875;
        border-color: #086875;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .verification-action svg {
        width: 17px;
        height: 17px;
    }

    /* =========================================================
       VERIFIER RESPONSIBILITIES
    ========================================================= */

    .responsibility-heading {
        color: var(--navy);
        font-size: 17px;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .responsibility-description {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.7;
        margin-bottom: 23px;
    }

    .responsibility-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .responsibility-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .responsibility-icon {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 34px;
        height: 34px;
        min-width: 34px;

        border-radius: 10px;
        background: #e5f7f5;
        color: #087f8c;
    }

    .responsibility-icon svg {
        height: 17px;
        width: 17px;
    }

    .responsibility-title {
        color: var(--navy);
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 5px;
    }

    .responsibility-text {
        color: var(--muted);
        font-size: 11px;
        line-height: 1.7;
    }

    /* =========================================================
       WORKFLOW INFORMATION
    ========================================================= */

    .workflow-note {
        margin-top: 20px;
        border: 1px solid #c9ede8;
        background: #effaf8;
        border-radius: 12px;
        padding: 16px 18px;
    }

    .workflow-note-title {
        color: #087f8c;
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 6px;
    }

    .workflow-note p {
        color: #386675;
        font-size: 12px;
        line-height: 1.7;
    }

    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 900px) {
        .verifier-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .verifier-heading h1 {
            font-size: 24px;
        }

        .verifier-card {
            padding: 20px;
        }

        .department-name {
            font-size: 18px;
        }

        .verification-action {
            width: 100%;
        }
    }

@endsection


@section('content')

<div class="verifier-dashboard">

    {{-- =========================================================
         PAGE HEADER
    ========================================================= --}}

    <div class="verifier-heading">

        <h1>
            PTJ Verifier Dashboard
        </h1>

        <p>
            Welcome, {{ auth()->user()->user_name }}.
            Review procurement requests from your assigned
            department before forwarding them to Ketua Jabatan
            for approval.
        </p>

    </div>


    {{-- =========================================================
         DASHBOARD CONTENT
    ========================================================= --}}

    <div class="verifier-grid">

        {{-- =====================================================
             LEFT - VERIFICATION WORKSPACE
        ====================================================== --}}

        <div class="verifier-card">

            <span class="verifier-label">

                <span class="verifier-label-dot"></span>

                PTJ Verifier

            </span>


            {{-- Department Information --}}

            <div class="department-label">
                Your Assigned Department
            </div>

            <div class="department-name">
                {{
                    auth()->user()
                        ->ptjDepartment
                        ?->department_name
                    ?? 'Not Assigned'
                }}
            </div>

            <div class="department-description">
                You are responsible for reviewing procurement
                requests submitted by PTJ staff within your
                assigned department.
            </div>


            <hr class="verifier-divider">


            {{-- Procurement Verification --}}

            <div class="workspace-header">

                <div class="workspace-icon">

                    <svg viewBox="0 0 24 24" fill="none">

                        <rect
                            x="5"
                            y="3"
                            width="14"
                            height="18"
                            rx="2"
                            stroke="currentColor"
                            stroke-width="1.8"
                        />

                        <path
                            d="M9 8H15M9 12H15M9 16H12"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        />

                    </svg>

                </div>

                <div>

                    <div class="workspace-title">
                        Procurement Verification
                    </div>

                    <div class="workspace-subtitle">
                        Review and forward procurement requests
                    </div>

                </div>

            </div>


            <p class="workspace-description">

                Access procurement requests awaiting verification.
                Review the submitted request details, supporting
                vendor quotations, AI evaluation and PTJ vendor
                proposal before making a verification decision.

                You may forward a verified request to Ketua Jabatan
                or return it to PTJ staff for correction.

            </p>


            {{-- Primary Navigation Action --}}

            <a
                href="{{ route('verifier.approvals.index') }}"
                class="verification-action"
            >

                <svg viewBox="0 0 24 24" fill="none">

                    <rect
                        x="4"
                        y="4"
                        width="16"
                        height="16"
                        rx="3"
                        stroke="currentColor"
                        stroke-width="1.8"
                    />

                    <path
                        d="M8 12L11 15L16 9"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />

                </svg>

                View Pending Verification

                <svg viewBox="0 0 24 24" fill="none">

                    <path
                        d="M5 12H19M13 6L19 12L13 18"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />

                </svg>

            </a>

        </div>


        {{-- =====================================================
             RIGHT - VERIFIER RESPONSIBILITIES
        ====================================================== --}}

        <div class="verifier-card">

            <h2 class="responsibility-heading">
                Your Responsibilities
            </h2>

            <p class="responsibility-description">

                Complete the verification process before
                the request proceeds to KJ.

            </p>


            <div class="responsibility-list">

                {{-- Step 1 --}}

                <div class="responsibility-item">

                    <div class="responsibility-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M5 4H15L19 8V20H5V4Z"
                                stroke="currentColor"
                                stroke-width="1.8"
                            />

                            <path
                                d="M15 4V8H19M8 12H16M8 16H14"
                                stroke="currentColor"
                                stroke-width="1.8"
                            />

                        </svg>

                    </div>

                    <div>

                        <div class="responsibility-title">
                            1. Review Request Details
                        </div>

                        <div class="responsibility-text">
                            Check submitted procurement items,
                            vendor quotations and supporting
                            information.
                        </div>

                    </div>

                </div>


                {{-- Step 2 --}}

                <div class="responsibility-item">

                    <div class="responsibility-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <circle
                                cx="12"
                                cy="12"
                                r="9"
                                stroke="currentColor"
                                stroke-width="1.8"
                            />

                            <path
                                d="M8 12L11 15L16 9"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                        </svg>

                    </div>

                    <div>

                        <div class="responsibility-title">
                            2. Verify Procurement Information
                        </div>

                        <div class="responsibility-text">
                            Review the PTJ vendor proposal,
                            selection justification and available
                            AI recommendation.
                        </div>

                    </div>

                </div>


                {{-- Step 3 --}}

                <div class="responsibility-item">

                    <div class="responsibility-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M4 12H20M14 6L20 12L14 18"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                        </svg>

                    </div>

                    <div>

                        <div class="responsibility-title">
                            3. Forward or Return
                        </div>

                        <div class="responsibility-text">
                            Forward the verified request to
                            Ketua Jabatan or return it to PTJ
                            staff for necessary corrections.
                        </div>

                    </div>

                </div>

            </div>


            {{-- Workflow Clarification --}}

            <div class="workflow-note">

                <div class="workflow-note-title">
                    Verification Authority
                </div>

                <p>

                    Verification confirms that the request
                    has been reviewed.

                    The Verifier does not approve the
                    procurement request or generate a
                    Local Order.

                    The KJ makes the departmental procurement
                    approval decision. Higher-value requests also
                    require an official JKSH B decision and Bendahari
                    verification before Local Order preparation.

                </p>

            </div>

        </div>

    </div>

</div>

@endsection
