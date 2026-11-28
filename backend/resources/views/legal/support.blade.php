@php
    // The app's Help row opens this page, and it's the Support URL in App Store Connect.
    $supportEmail = config('headcanon.support_email');
@endphp
<x-legal-page title="Help">
    @if ($supportEmail)
        <p>
            Write to us at <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>. A person reads every message.
        </p>
    @else
        <p>To report an episode, use … → Report episode in the app. Our team reads every report.</p>
    @endif

    <h2>Cancel Headcanon Plus</h2>
    <p>
        Plus is billed by the App Store or Google Play, so you cancel it there: in the app, go to Settings →
        Subscription → Manage subscription, or open your App Store or Google Play account's subscriptions. Cancel at
        least 24 hours before the week ends to avoid the next charge.
    </p>

    <h2>Plus isn't unlocking</h2>
    <p>
        In the app, go to Settings → Restore purchases. It brings back Plus bought on another phone or before a
        reinstall, as long as you use the same App Store or Google Play account.
    </p>

    <h2>Keep Headcanon on a new phone</h2>
    <p>
        On iPhone, go to Settings → Sign in with Apple. Sign in the same way on your new phone, and your Plus, My List
        and progress come with you.
    </p>

    <h2>Delete your account</h2>
    <p>
        Go to Settings → Delete account. It deletes your account and its data, but it doesn't cancel a subscription:
        cancel that in your App Store or Google Play account.
    </p>

    <h2>Report an episode</h2>
    <p>
        Tap … on the episode, then Report episode. Choose intellectual property if you own the rights to something it
        uses.
        @if ($supportEmail)
            Then email <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a> with the details of your claim.
        @endif
    </p>
</x-legal-page>
