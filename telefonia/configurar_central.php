<?php
/**
 * ENLAZA Telecom | configurar_central.php
 * Configura una central Issabel como PBX1 (matriz) o PBX2 (sucursal):
 * quita extensiones de la otra sede, crea la troncal SIP por IP hacia la
 * otra central y la ruta saliente correspondiente.
 * Uso (como root en la central):
 *   php configurar_central.php pbx1 10.10.10.131   # IP de la PBX2
 *   php configurar_central.php pbx2 10.10.10.130   # IP de la PBX1
 * No contiene claves: las extensiones conservan su "secret".
 */
$bootstrap_settings['issabelpbx_auth'] = false;
include '/etc/issabelpbx.conf';

[$_, $rol, $ip_otra] = $argv + [null, null, null];
if (!in_array($rol, ['pbx1', 'pbx2'], true) || !filter_var($ip_otra, FILTER_VALIDATE_IP)) {
    exit("Uso: php configurar_central.php <pbx1|pbx2> <ip_otra_central>\n");
}

$cfg = [
    'pbx1' => ['borrar' => ['2000', '2001', '2002'], 'troncal' => 'enlaza-matriz-sucursal', 'canal' => 'pbx2',
               'ruta' => 'a-sucursal', 'patrones' => ['2XXX']],
    'pbx2' => ['borrar' => ['1001', '1002', '2000'], 'troncal' => 'enlaza-sucursal-matriz', 'canal' => 'pbx1',
               'ruta' => 'a-matriz',   'patrones' => ['1XXX', '120', '7000']],
][$rol];

global $db;

// 1. Quitar extensiones que pertenecen a la otra sede
foreach ($cfg['borrar'] as $ext) {
    if (core_users_get($ext)) {
        core_users_del($ext);
        core_devices_del($ext);
        if (function_exists('voicemail_mailbox_del')) { @voicemail_mailbox_del($ext); }
        echo "· extensión $ext eliminada\n";
    }
}

// 2. En la PBX2 (clon) quitar lo heredado que no le corresponde: troncal Quito, su ruta, IVR y accesos
if ($rol === 'pbx2') {
    foreach ($db->getCol("SELECT trunkid FROM trunks WHERE LOWER(name)='quito'") as $id) {
        core_trunks_del($id); echo "· troncal Quito eliminada\n";
    }
    foreach ($db->getCol("SELECT route_id FROM outbound_routes WHERE name='a-Quito'") as $id) {
        core_routing_delbyid($id); echo "· ruta a-Quito eliminada\n";
    }
    if (function_exists('ivr_delete')) { foreach ($db->getCol('SELECT id FROM ivr_details') as $id) { ivr_delete($id); echo "· IVR $id eliminado (el IVR vive en PBX1)\n"; } }
    if (function_exists('miscapps_delete')) { foreach ($db->getCol('SELECT miscapps_id FROM miscapps') as $id) { miscapps_delete($id); echo "· acceso al IVR eliminado\n"; } }
    $db->query("DELETE FROM incoming WHERE destination LIKE 'ivr-%'");
}

// 3. Troncal SIP por IP hacia la otra central
$existe = $db->getOne("SELECT trunkid FROM trunks WHERE name='{$cfg['troncal']}'");
// En estas centrales chan_sip (troncales) escucha en 5066; PJSIP (extensiones) en 5060
$peer = "type=friend\nhost={$ip_otra}\nport=5066\ncontext=from-internal\nqualify=yes\ninsecure=port,invite\ndisallow=all\nallow=ulaw&alaw\ndtmfmode=rfc2833\ncanreinvite=no\nnat=no";
if (!$existe) {
    $existe = core_trunks_add('sip', $cfg['canal'], '', '', '', $peer, '', '', '', '', '', 'off', $cfg['troncal'], '', 'off', false);
    echo "· troncal {$cfg['troncal']} creada (id $existe) → $ip_otra\n";
} else {
    echo "· troncal {$cfg['troncal']} ya existe (id $existe)\n";
}

// 4. Ruta saliente hacia la otra sede
$hay_ruta = (bool)$db->getOne("SELECT COUNT(*) FROM outbound_routes WHERE name='{$cfg['ruta']}'");
if (!$hay_ruta) {
    $patrones = [];
    foreach ($cfg['patrones'] as $p) {
        $patrones[] = ['prepend_digits' => '', 'match_pattern_prefix' => '', 'match_pattern_pass' => $p, 'match_cid' => ''];
    }
    core_routing_addbyid($cfg['ruta'], '', '', '', '', 'on', 'default', '', $patrones, [$existe], 0, '');
    echo "· ruta {$cfg['ruta']} creada: " . implode(', ', $cfg['patrones']) . "\n";
}

// 5. PBX1: completar el IVR existente con las opciones de la sucursal y el acceso 7000
if ($rol === 'pbx1') {
    $ivr = $db->getOne('SELECT id FROM ivr_details ORDER BY id LIMIT 1');
    if ($ivr) {
        foreach (['3' => 'from-internal,2001,1', '4' => 'from-internal,2002,1'] as $tecla => $dest) {
            $db->query("DELETE FROM ivr_entries WHERE ivr_id=$ivr AND selection='$tecla'");
            $db->query("INSERT INTO ivr_entries (ivr_id, selection, dest, ivr_ret, spoken) VALUES ($ivr, '$tecla', '$dest', 0, '')");
        }
        echo "· IVR $ivr: tecla 3 → 2001 y tecla 4 → 2002 (sucursal)\n";
        if (!$db->getOne("SELECT COUNT(*) FROM miscapps WHERE ext='7000'")) {
            miscapps_add('IVR ENLAZA', '7000', "ivr-$ivr,s,1");
            echo "· acceso al IVR en 7000 (además del 120)\n";
        }
    }
}

needreload();
echo "Listo. Aplicando configuración...\n";
