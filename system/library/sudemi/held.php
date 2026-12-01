<?php
/**
 * A held catalogue sync the shop owner still has to decide on (core 2026-11-30).
 *
 * When a full sync leaves out a large share of the listed products, sudemi takes the left-out
 * products off sale at once ("temporarily unavailable") and holds the removal until the shop
 * owner decides in the sudemi seller portal: remove them, or keep them. While it is undecided the
 * heartbeat answer carries held_sync; once decided it is absent. The copy kept here follows the
 * heartbeat: replaced on every successful beat and cleared when the key is missing, so the admin
 * alert goes away by itself after the owner decided.
 *
 * This is data from the network that ends up in the admin page, so only well-formed values are
 * kept (numbers as numbers, at most 10 short example titles); the templates escape them too.
 *
 * @license GPL-3.0-or-later
 */

namespace Sudemi;

class HeldSync
{
    const SETTING = 'sudemi_held_sync';

    /** sudemi sends at most 10 example product titles. */
    const EXAMPLES = 10;
    const TITLE_MAX = 200;

    /** Where the shop owner decides: the seller portal's Shops & connections page. */
    const PORTAL_PATH = '/seller/integrations';
    const DEFAULT_PORTAL = 'https://sudemi.com';

    /**
     * Replaces the stored notice with the heartbeat's held_sync (missing or malformed clears it).
     *
     * @param object     $store the setting store
     * @param array|null $held  the held_sync block of a 200 heartbeat answer
     */
    public static function remember($store, $held)
    {
        $clean = self::clean($held);
        if ($clean === null) {
            $store->delete(self::SETTING);

            return;
        }
        $store->write(self::SETTING, json_encode($clean));
    }

    /**
     * Stores what a commit answered with status "held", so the alert shows at once instead of
     * after the next heartbeat (which then replaces it with the full notice, examples included).
     *
     * @param object $store  the setting store
     * @param string $syncId the sync that was held
     * @param array  $body   the commit answer
     */
    public static function rememberCommit($store, $syncId, array $body)
    {
        $removed = isset($body['removed_products']) ? $body['removed_products']
            : (isset($body['would_delist']) ? $body['would_delist'] : null);
        $listed = isset($body['listed_products']) ? $body['listed_products']
            : (isset($body['live_products']) ? $body['live_products'] : null);
        self::remember($store, array(
            'sync_id' => (string) $syncId,
            'removed_products' => $removed,
            'listed_products' => $listed,
            'unavailable_now' => true,
            'examples' => array(),
        ));
    }

    /** The stored notice, or null when no held sync waits for the shop owner. */
    public static function read($store)
    {
        $raw = $store->read(self::SETTING);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        return self::clean($decoded);
    }

    public static function forget($store)
    {
        $store->delete(self::SETTING);
    }

    /**
     * The seller portal page where the shop owner decides, on the sudemi this shop is connected
     * to: https://api.<host> and https://<host>/api both lead to https://<host>/seller/integrations.
     */
    public static function portalUrl($apiBase)
    {
        $parts = is_string($apiBase) ? parse_url($apiBase) : false;
        if (!is_array($parts) || empty($parts['host']) || !in_array(isset($parts['scheme']) ? strtolower($parts['scheme']) : '', array('http', 'https'), true)) {
            return self::DEFAULT_PORTAL . self::PORTAL_PATH;
        }
        $host = strtolower($parts['host']);
        if (strpos($host, 'api.') === 0) {
            $host = substr($host, 4);
        }
        if (!preg_match('/^[a-z0-9.-]+$/', $host) || $host === '') {
            return self::DEFAULT_PORTAL . self::PORTAL_PATH;
        }
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

        return strtolower($parts['scheme']) . '://' . $host . $port . self::PORTAL_PATH;
    }

    /** A well-formed copy of a held_sync block, or null when it is missing or says nothing. */
    private static function clean($held)
    {
        if (!is_array($held)) {
            return null;
        }
        $removed = isset($held['removed_products']) && is_numeric($held['removed_products']) ? (int) $held['removed_products'] : 0;
        $listed = isset($held['listed_products']) && is_numeric($held['listed_products']) ? (int) $held['listed_products'] : 0;
        if ($removed <= 0) {
            return null;
        }
        $examples = array();
        if (isset($held['examples']) && is_array($held['examples'])) {
            foreach ($held['examples'] as $title) {
                if (!is_string($title) && !is_numeric($title)) {
                    continue;
                }
                $title = trim(preg_replace('/\s+/u', ' ', (string) $title));
                if ($title === '') {
                    continue;
                }
                if (function_exists('mb_substr')) {
                    $title = mb_substr($title, 0, self::TITLE_MAX, 'UTF-8');
                } else {
                    $title = substr($title, 0, self::TITLE_MAX);
                }
                $examples[] = $title;
                if (count($examples) >= self::EXAMPLES) {
                    break;
                }
            }
        }
        $syncId = isset($held['sync_id']) && is_string($held['sync_id']) && preg_match('/^[A-Za-z0-9-]{1,64}$/', $held['sync_id']) ? $held['sync_id'] : '';
        $since = isset($held['held_since']) && is_string($held['held_since']) && preg_match('/^[0-9T:.+Z-]{1,40}$/', $held['held_since']) ? $held['held_since'] : '';

        return array(
            'sync_id' => $syncId,
            'held_since' => $since,
            'removed_products' => $removed,
            'listed_products' => max($listed, $removed),
            'unavailable_items' => isset($held['unavailable_items']) && is_numeric($held['unavailable_items']) ? (int) $held['unavailable_items'] : $removed,
            'unavailable_now' => !isset($held['unavailable_now']) || !empty($held['unavailable_now']),
            'examples' => $examples,
        );
    }
}
