{{--
    The forced-enrolment screen — where App\Http\Middleware\EnsureMfaEnforced
    sends an account whose audience has MFA switched on and which has no factor
    yet.

    Two panes on a wide card: what is happening and what is left to do on the
    left, the shared App\Livewire\Security\MfaPanel on the right. Mounted once
    per portal (admin.mfa.required / dealer.mfa.required / delivery.mfa.required)
    so the panel, the passkey routes it drives and the session stay on the host
    whose policy is being enforced.

    MfaRequired::render() supplies the layout with ->layout(). That layout ships
    its own hand-written CSS rather than the Tailwind bundle, so this screen
    carries its own small stylesheet instead of utility classes.

    No reload on success: the panel dispatches mfa-updated, MfaRequired
    re-renders, and the "Continue" button appears. A reload would discard the
    recovery codes the panel has just put on screen, which are shown only once.
--}}
<div class="mfa-screen">
    <style>
        .mfa-screen {
            display: grid; grid-template-columns: minmax(250px, .82fr) minmax(0, 1.18fr);
            gap: clamp(28px, 4vw, 48px); width: 100%; text-align: left; align-items: start;
        }
        .mfa-side { display: flex; flex-direction: column; gap: 24px; padding-top: 2px; }
        .mfa-main { min-width: 0; display: flex; flex-direction: column; gap: 16px; }

        .mfa-eyebrow {
            align-self: flex-start; display: inline-flex; align-items: center; gap: 7px;
            padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;
            letter-spacing: .03em; color: #bae6fd; background: rgba(14, 165, 233, .16);
            border: 1px solid rgba(125, 211, 252, .3);
        }
        .mfa-title { margin: 0; font-size: clamp(25px, 2.3vw, 32px); line-height: 1.15; letter-spacing: -.025em; font-weight: 700; color: #fff; }
        .mfa-lead { margin: 10px 0 0; max-width: 40ch; font-size: 14px; line-height: 1.7; color: #cbd5e1; }

        .mfa-steps { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 18px; }
        .mfa-step { display: flex; gap: 12px; align-items: flex-start; }
        .mfa-step__dot {
            flex: none; width: 28px; height: 28px; border-radius: 999px; margin-top: 1px;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; color: #cbd5e1;
            background: rgba(148, 163, 184, .18); border: 1px solid rgba(148, 163, 184, .35);
        }
        .mfa-step--done .mfa-step__dot { background: #10b981; border-color: #10b981; color: #fff; }
        .mfa-step__name { margin: 0; font-size: 13.5px; font-weight: 650; color: #f1f5f9; }
        .mfa-step__desc { margin: 3px 0 0; font-size: 12px; line-height: 1.6; color: #a8b6c8; }

        .mfa-done {
            margin-top: 20px;
            display: flex; flex-direction: column; gap: 12px; padding: 16px 18px; border-radius: 14px;
            background: #ecfdf5; border: 1px solid #a7f3d0;
        }
        .mfa-done__title { margin: 0; font-size: 14.5px; font-weight: 700; color: #064e3b; }
        .mfa-done__hint { margin: 0; font-size: 12.5px; line-height: 1.5; color: #047857; }
        .mfa-done__cta {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 18px; border-radius: 10px; font-size: 14px; font-weight: 600;
            background: #059669; color: #fff; text-decoration: none;
            transition: background .15s, transform .15s;
        }
        .mfa-done__cta:hover { background: #047857; transform: translateY(-1px); }
        .mfa-skip {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; min-height: 48px; padding: 12px 18px; border-radius: 12px;
            border: 1px solid rgba(191, 219, 254, .35); background: rgba(15, 35, 58, .42);
            color: #eaf4ff; font-size: 13px; font-weight: 600; cursor: pointer;
            transition: background .18s ease, border-color .18s ease, transform .18s ease;
        }
        .mfa-skip:hover { background: rgba(30, 123, 196, .24); border-color: rgba(191, 219, 254, .65); transform: translateY(-1px); }
        .mfa-skip:focus-visible { outline: 3px solid rgba(125, 211, 252, .75); outline-offset: 3px; }
        .mfa-skip-note { margin: -8px 0 0; text-align: center; color: #a8b6c8; font-size: 11.5px; line-height: 1.5; }

        .mfa-foot {
            display: flex; flex-direction: column; gap: 8px; padding-top: 18px;
            border-top: 1px solid rgba(148, 163, 184, .25);
        }
        .mfa-foot__out {
            align-self: flex-start; background: none; border: 0; padding: 0; cursor: pointer;
            font-size: 13px; font-weight: 500; color: #cbd5e1; text-decoration: underline;
        }
        .mfa-foot__out:hover { color: #fff; }
        .mfa-foot__help { margin: 0; max-width: 42ch; font-size: 12px; line-height: 1.6; color: #a8b6c8; }

        /* The steps on the left already say what is required, so the panel's own
           warning is redundant here. */
        .mfa-main .mfa-required-callout { display: none; }

        @media (max-width: 860px) {
            .mfa-screen { grid-template-columns: minmax(0, 1fr); gap: 30px; }
            .mfa-side { gap: 20px; }
            .mfa-title { font-size: 24px; }
        }
        @media (max-width: 480px) {
            .mfa-screen { gap: 24px; }
            .mfa-steps { gap: 14px; }
            .mfa-foot { padding-top: 15px; }
        }
    </style>

    <aside class="mfa-side">
        {{-- The layout skips its own centred logo on a wide card (see
             layouts/auth/split.blade.php); this is the one, class and all, so it
             keeps the same glow. --}}
        <div class="auth-logo-wrap">
            <img src="{{ versioned_asset(\App\Models\Setting::get('site_icon') ?: '/default/logo.png') }}"
                alt="{{ config('app.name') }}" style="display: block; max-width: 100px;">
        </div>

        <span class="mfa-eyebrow">
            <flux:icon.shield-check class="size-4" /> {{ __('Security check') }}
        </span>

        <div>
            <h1 class="mfa-title">{{ __('Two-factor authentication') }}</h1>
            <p class="mfa-lead">
                {{ $hasFactor
                    ? __('Your account is protected. You can carry on to the portal.')
                    : __('This portal asks for a second sign-in step. Pick one method on the right, it takes about a minute.') }}
            </p>
        </div>

        <ol class="mfa-steps">
            <li class="mfa-step {{ $hasFactor ? 'mfa-step--done' : '' }}">
                <span class="mfa-step__dot">
                    @if ($hasFactor)
                        <flux:icon.check class="size-4" />
                    @else
                        1
                    @endif
                </span>
                <div>
                    <p class="mfa-step__name">{{ __('Choose a method') }}</p>
                    <p class="mfa-step__desc">{{ __('An authenticator app or a passkey. One is enough.') }}</p>
                </div>
            </li>
            <li class="mfa-step">
                <span class="mfa-step__dot">2</span>
                <div>
                    <p class="mfa-step__name">{{ __('Save your recovery codes') }}</p>
                    <p class="mfa-step__desc">{{ __('Shown once after you turn on an authenticator app. Keep them somewhere safe.') }}</p>
                </div>
            </li>
            <li class="mfa-step">
                <span class="mfa-step__dot">3</span>
                <div>
                    <p class="mfa-step__name">{{ __('Continue to the portal') }}</p>
                    <p class="mfa-step__desc">{{ __('You will be asked for this step each time you sign in.') }}</p>
                </div>
            </li>
        </ol>

        <div class="mfa-foot">
            <form method="POST" action="{{ $logoutRoute }}">
                @csrf
                <button type="submit" class="mfa-foot__out">{{ __('Sign out') }}</button>
            </form>
            <p class="mfa-foot__help">
                @if ($requiredForAdmin)
                    {{ __('Need help? Another administrator can turn this requirement off for your role in Roles.') }}
                @else
                    {{ __('Need help? Your administrator can turn this requirement off for your role in Roles.') }}
                @endif
            </p>
        </div>
    </aside>

    <main class="mfa-main">
        <livewire:security.mfa-panel :required="true" />

        {{-- Under the panel, where the eye ends up after turning a method on —
             and below the recovery codes the panel shows, so the button is
             never the first thing reached for before they are saved. --}}
        @if ($hasFactor)
            <div class="mfa-done" role="status">
                <p class="mfa-done__title">{{ __('Two-factor authentication is on') }}</p>
                <p class="mfa-done__hint">{{ __('If you just turned on an authenticator app, save the recovery codes first. They are shown only once.') }}</p>
                <a href="{{ $continueUrl }}" class="mfa-done__cta">
                    {{ __('Continue to dashboard') }}
                    <flux:icon.arrow-right class="size-4" />
                </a>
            </div>
        @elseif ($skipAllowed)
            <button type="button" wire:click="skip" wire:loading.attr="disabled" class="mfa-skip">
                {{ __('Skip for now and continue to dashboard') }}
                <flux:icon.arrow-right class="size-4" />
            </button>
            <p class="mfa-skip-note">{{ __('You can set this up later. This reminder will appear again the next time you sign in.') }}</p>
        @endif
    </main>
</div>
