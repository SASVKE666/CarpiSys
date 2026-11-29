<?php

namespace App\Support;

/**
 * Detecta la dirección pública con la que se está sirviendo CarpiSys a través de un túnel de
 * Cloudflare. En los túneles gratuitos ("quick tunnels") la dirección cambia cada vez que se
 * reinicia el servicio, así que se calcula en cada visita y nunca se guarda.
 */
class TunnelUrl
{
    /**
     * @param string        $host          Host de la petición actual (sin puerto), p. ej. "abc.trycloudflare.com".
     * @param string        $origin        Esquema + host (+ puerto) de la petición actual.
     * @param callable|null $fetchHostname Devuelve el hostname que informa cloudflared, o null.
     *                                     Se usa solo cuando la persona entró por localhost o por IP.
     */
    public static function detect(string $host, string $origin, ?callable $fetchHostname = null): ?string
    {
        // 1. Ya entraron por el túnel: esa es la dirección vigente.
        if (! self::esLocal($host)) {
            return $origin;
        }

        // 2. Entraron desde la propia computadora: se le pregunta a cloudflared por su dirección.
        if ($fetchHostname !== null) {
            try {
                $hostname = $fetchHostname();
            } catch (\Throwable) {
                return null;
            }
            if (is_string($hostname) && self::esHostnameDeTunel($hostname)) {
                return 'https://' . strtolower($hostname);
            }
        }

        return null;
    }

    /** localhost, direcciones IP (v4 o v6) y nombres sin punto no son una dirección pública. */
    public static function esLocal(string $host): bool
    {
        $host = trim($host, '[]');

        return $host === ''
            || $host === 'localhost'
            || ! str_contains($host, '.') && ! str_contains($host, ':')
            || filter_var($host, FILTER_VALIDATE_IP) !== false;
    }

    /** Solo se acepta lo que informa cloudflared si parece un subdominio de trycloudflare.com. */
    public static function esHostnameDeTunel(string $hostname): bool
    {
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)*\.trycloudflare\.com$/i', $hostname);
    }
}
