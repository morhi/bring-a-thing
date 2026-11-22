<?php

namespace App\Actions\Auth;

use Illuminate\Http\Request;

class IntendedPath
{
    /**
     * Read the page a guest was bounced from as a path on this host.
     *
     * The `auth` middleware stores that page in the session. A magic link
     * may open in another browser, so the login request copies it into the
     * signed link. A page on another host resolves to nothing.
     */
    public function fromSession(Request $request): ?string
    {
        $url = $request->session()->get('url.intended');

        if (! is_string($url)) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || ($parts['host'] ?? null) !== $request->getHost()) {
            return null;
        }

        return $this->sanitize(($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''));
    }

    /**
     * Accept only a path on this app, so a login never redirects to another site.
     */
    public function sanitize(mixed $path): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/')) {
            return null;
        }

        if (str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return null;
        }

        return $path;
    }
}
