@php
    // PLACEHOLDER: a draft for the first build. The owners must have it reviewed and fill in every [bracketed] part.
    $supportEmail = config('headcanon.support_email');
@endphp
<x-legal-page title="Terms of Use" updated="[date of review]" :placeholder="true">
    <p>
        These terms are an agreement between you and [company legal name] ("Headcanon", "we"), the maker of the
        Headcanon app and headcanon's web pages. By using Headcanon you agree to them. If you don't agree, please
        don't use Headcanon.
    </p>

    <h2>1. What Headcanon is</h2>
    <p>
        Headcanon shows short, vertical drama episodes that are fan fiction: new stories with characters from
        existing worlds. Every series is an <strong>unofficial fan work</strong>. It isn't affiliated with, endorsed by
        or sponsored by the owners of those worlds or characters. Episodes are <strong>made with AI</strong>, and every
        character is <strong>18 or older</strong>.
    </p>

    <h2>2. Using Headcanon</h2>
    <ul>
        <li>You must be at least [minimum age] to use Headcanon.</li>
        <li>
            You don't need an account. Headcanon creates an anonymous identity for your device the first time you open
            the app. You can choose to Sign in with Apple, so your subscription, My List and progress move with you to a
            new phone.
        </li>
        <li>You can delete your account at any time in Settings → Delete account.</li>
    </ul>

    <h2>3. Headcanon Plus</h2>
    <ul>
        <li>
            The first episodes of every series are free. <strong>Headcanon Plus</strong> unlocks every episode of every
            series. It's one weekly subscription, at the price the App Store or Google Play shows before you buy. There
            are no coins and no per-episode purchases.
        </li>
        <li>
            Payment is charged to your App Store or Google Play account when you confirm the purchase. Your subscription
            <strong>renews automatically every week</strong>, and your account is charged for the next week within the 24
            hours before the current one ends, unless you cancel at least 24 hours before it ends.
        </li>
        <li>
            You manage or cancel the subscription in your App Store or Google Play account settings, or from Settings →
            Subscription in the app. Deleting your Headcanon account doesn't cancel it.
        </li>
        <li>Refunds are handled by Apple or Google under their own policies. [Any other refund terms.]</li>
    </ul>

    <h2>4. Fan votes</h2>
    <p>
        You can vote on what happens next in episodes you can watch. Votes help us choose where a story goes, but we
        decide what's made, and a vote doesn't give you any rights in the result.
    </p>

    <h2>5. What you may not do</h2>
    <ul>
        <li>Copy, record, re-upload or sell episodes, or get around the subscription.</li>
        <li>Interfere with Headcanon, its servers or other people's use of it.</li>
        <li>Use Headcanon to break the law. [Other restrictions.]</li>
    </ul>

    <h2>6. Reports and rights holders</h2>
    <p>
        If you think an episode infringes your intellectual property, shows a character who looks under 18, or
        shouldn't be on Headcanon for another reason, report it from the episode (… → Report episode).
        @if ($supportEmail)
            Rights holders can also write to <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
        @endif
        We review every report and take episodes down where needed. [Notice-and-takedown procedure and designated agent, if any.]
    </p>

    <h2>7. Our content</h2>
    <p>
        [Ownership of the episodes, the app and Headcanon's brand, and the licence you get to watch.]
    </p>

    <h2>8. Disclaimers and liability</h2>
    <p>
        [Headcanon is provided as is. Limits of liability, as allowed by the law that applies to you.]
    </p>

    <h2>9. Changes</h2>
    <p>
        We may change these terms. If a change matters, we'll tell you in the app before it applies. [How notice is
        given, and when changes take effect.]
    </p>

    <h2>10. Law and disputes</h2>
    <p>[Governing law and where disputes are heard.]</p>

    <h2>11. Contact</h2>
    <p>
        [Company legal name and address.]
        @if ($supportEmail)
            Email: <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
        @endif
    </p>
</x-legal-page>
