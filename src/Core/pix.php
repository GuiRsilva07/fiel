<?php
declare(strict_types=1);

/**
 * Pix "copia e cola" (BR Code estático, padrão EMV do Banco Central).
 * Funciona em qualquer app de banco, sem API e sem taxa.
 */
function pix_payload(string $key, string $name, string $city, int $amountCents = 0, string $txid = '***', string $message = ''): string
{
    $f = static fn(string $id, string $v): string => $id . str_pad((string)strlen($v), 2, '0', STR_PAD_LEFT) . $v;

    $account = $f('00', 'br.gov.bcb.pix') . $f('01', pix_normalize_key($key));
    if ($message !== '') $account .= $f('02', mb_substr(pix_ascii($message), 0, 40));

    $payload = $f('00', '01')
        . $f('26', $account)
        . $f('52', '0000')
        . $f('53', '986')
        . ($amountCents > 0 ? $f('54', number_format($amountCents / 100, 2, '.', '')) : '')
        . $f('58', 'BR')
        . $f('59', substr(pix_ascii($name) ?: 'LOJA', 0, 25))
        . $f('60', substr(pix_ascii($city) ?: 'BRASIL', 0, 15))
        . $f('62', $f('05', substr(preg_replace('/[^A-Za-z0-9]/', '', $txid) ?: '***', 0, 25)))
        . '6304';

    return $payload . pix_crc16($payload);
}

/** Telefone vira +55…, CPF/CNPJ só dígitos, e-mail minúsculo, chave aleatória como está. */
function pix_normalize_key(string $key): string
{
    $key = trim($key);
    if (str_contains($key, '@')) return strtolower($key);
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $key)) return strtolower($key);
    $d = only_digits($key);
    if (str_starts_with($key, '+')) return '+' . $d;
    // Celular escrito como telefone, "(11) 98765-4321": vira +55. Só dígitos continua CPF/CNPJ.
    if (preg_match('/[()\s]/', $key) && in_array(strlen($d), [10, 11], true)) return '+55' . $d;
    return $d !== '' ? $d : $key;
}

function pix_ascii(string $s): string
{
    // Mapa próprio em vez de iconv: no Alpine (musl) o //TRANSLIT não translitera.
    $t = strtr($s, [
        'á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n',
        'Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I',
        'Ó'=>'O','Ò'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U','Ç'=>'C','Ñ'=>'N',
    ]);
    $t = strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', $t) ?? '');
    return trim(preg_replace('/\s+/', ' ', $t) ?? '');
}

function pix_crc16(string $data): string
{
    $crc = 0xFFFF;
    $len = strlen($data);
    for ($i = 0; $i < $len; $i++) {
        $crc ^= ord($data[$i]) << 8;
        for ($b = 0; $b < 8; $b++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
