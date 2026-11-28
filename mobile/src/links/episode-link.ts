/**
 * An Episode link (`https://{host}/s/{slug}/e/{number}`, or the app's own
 * `headcanon://s/{slug}/e/{number}`) as the app path that opens it, or null
 * for any other URL. The host isn't checked: whichever domain an ad used, the
 * path names the Episode.
 */
export function episodeLinkPath(url: string): string | null {
  const match = /^[a-z][a-z0-9+.-]*:\/\/(?:[^/?#]*\/)?s\/([^/?#]+)\/e\/(\d+)\/?(?:[?#].*)?$/i.exec(url.trim());
  return match ? `/s/${match[1]}/e/${match[2]}` : null;
}
