@php
    // PLACEHOLDER: a draft for the first build. The owners must have it reviewed and fill in every [bracketed] part.
    $supportEmail = config('headcanon.support_email');
@endphp
<x-legal-page title="Privacy Policy" updated="[date of review]" :placeholder="true">
    <p>
        This policy says what [company legal name] ("Headcanon", "we") collects when you use the Headcanon app and its
        web pages, why, and the choices you have.
    </p>

    <h2>What we collect</h2>
    <ul>
        <li>
            <strong>A device identity.</strong> The first time you open the app, it makes a random id for your install,
            and our servers give it a token. You don't need an account, a name or an email to watch.
        </li>
        <li>
            <strong>Sign in with Apple, if you choose it.</strong> Apple gives us an identifier for you and, if you
            share one, an email address (which may be an Apple private relay address). We use them only to keep your
            account the same across phones.
        </li>
        <li>
            <strong>What you do in the app:</strong> which episodes you watch and how far, your Anime or Real choice,
            likes, My List, Continue watching, your fan votes and any reports you send.
        </li>
        <li>
            <strong>Your subscription.</strong> Apple or Google handle payment; we never see your card. RevenueCat tells
            us whether you have Headcanon Plus and when it renews or ends, and which series' paywall you subscribed
            from.
        </li>
        <li>
            <strong>Notifications, if you allow them:</strong> a push token, so we can tell you when a series you asked
            about goes live or your ending drops.
        </li>
        <li>
            <strong>Ads attribution.</strong> [If the Meta SDK is turned on:] the app shares your device's advertising
            identifier and app events with Meta, and our web episode pages may use the Meta Pixel, so we can tell which
            ads bring people to Headcanon. [Describe the App Tracking Transparency choice and any cookie notice.]
        </li>
    </ul>

    <h2>Who helps us</h2>
    <p>
        We use service providers that process data for us: Laravel Cloud (hosting), Bunny (video), RevenueCat
        (subscriptions), Apple and Google (purchases, Sign in with Apple and notifications), Expo (notifications)
        and Meta (ads attribution). [Confirm the list, and say where data is stored.] We don't sell your data.
        [Any other sharing.]
    </p>

    <h2>How long we keep it</h2>
    <p>
        We keep your data while you use Headcanon. When you choose <strong>Delete account</strong> in Settings, we
        delete your device identity, your Sign in with Apple identifier and email, your progress, likes, My List,
        Continue watching and notification tokens. Your fan votes stay in each vote's results, no longer linked to
        anything that identifies you. Reports you sent stay with our team so they can be handled. Deleting your
        account doesn't cancel a subscription: cancel it in your App Store or Google Play account. [Backups and other
        retention periods.]
    </p>

    <h2>Your choices and rights</h2>
    <ul>
        <li>You can use Headcanon without signing in.</li>
        <li>You can turn notifications off in your phone's settings.</li>
        <li>You can delete your account in Settings → Delete account.</li>
        <li>[Rights under the laws that apply, e.g. access, correction and objection, and how to use them.]</li>
    </ul>

    <h2>Children</h2>
    <p>Headcanon isn't for children under [minimum age], and we don't knowingly collect their data.</p>

    <h2>Changes</h2>
    <p>If we change this policy in a way that matters, we'll tell you in the app.</p>

    <h2>Contact</h2>
    <p>
        [Company legal name and address, and data protection contact if any.]
        @if ($supportEmail)
            Email: <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
        @endif
    </p>
</x-legal-page>
