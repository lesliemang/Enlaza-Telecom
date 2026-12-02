-- Datos iniciales de ENLAZA Telecom (sin usuarios: se crean con scripts/crear_usuario_portal.php)
USE enlaza_pice;

INSERT INTO sedes (nombre, ciudad, red) VALUES
 ('Matriz Ambato',     'Ambato',    '10.10.10.0/24'),
 ('Sucursal Riobamba', 'Riobamba',  '10.10.10.0/24'),
 ('Cliente: Cooperativa Andina', 'Latacunga', '192.168.30.0/24')
ON DUPLICATE KEY UPDATE ciudad = VALUES(ciudad), red = VALUES(red);

INSERT INTO extensiones (extension, nombre, departamento, sede_id, central, correo) VALUES
 ('1001', 'Gerencia General',       'Gerencia',  1, 'PBX1', 'gerencia@enlaza.ec'),
 ('1002', 'Soporte Técnico / NOC',  'Soporte',   1, 'PBX1', 'soporte@enlaza.ec'),
 ('2001', 'Ventas Riobamba',        'Ventas',    2, 'PBX2', 'ventas@enlaza.ec'),
 ('2002', 'Proyectos e Instalación','Proyectos', 2, 'PBX2', 'proyectos@enlaza.ec')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO equipos (codigo, tipo, marca, modelo, serie, ip, mac, puerto_check, sede_id, ubicacion, estado, responsable, fecha_adquisicion, observaciones) VALUES
 ('ENZ-SRV-001','Servidor','Dell','PowerEdge T150 (VM Rocky Linux 9)','SRV-T150-0001','10.10.10.129',NULL,80,1,'Rack principal','Operativo','NOC','2025-03-10','Servidor de servicios: Apache, PHP, MariaDB, Docker, WordPress y Portal PICE'),
 ('ENZ-PBX-001','Central IP','Issabel','Issabel 5 (VM)','PBX-MAT-0001','10.10.10.130',NULL,443,1,'Rack principal','Operativo','Soporte','2025-03-10','PBX1 - Matriz Ambato, extensiones 1XXX'),
 ('ENZ-PBX-002','Central IP','Issabel','Issabel 5 (VM)','PBX-RIO-0001','10.10.10.131',NULL,443,2,'Rack sucursal','Operativo','Soporte','2025-04-02','PBX2 - Sucursal Riobamba, extensiones 2XXX'),
 ('ENZ-RTR-001','Router','MikroTik','hEX RB750Gr3','HEX-8812-AA01','10.10.10.1','DC:2C:6E:11:22:01',80,1,'Rack principal','Operativo','NOC','2024-11-20','Gateway de la matriz'),
 ('ENZ-SW-001','Switch','TP-Link','TL-SG2210P','2210P-4471','10.10.10.2','50:C7:BF:33:10:02',80,1,'Rack principal','Operativo','NOC','2024-11-20','Switch PoE para teléfonos IP'),
 ('ENZ-AP-001','Access Point','Ubiquiti','UniFi U6 Lite','U6L-90012',NULL,'74:83:C2:AA:00:11',NULL,1,'Recepción','Mantenimiento','Soporte','2025-01-15','Revisar firmware'),
 ('ENZ-TEL-001','Teléfono IP','Grandstream','GXP1625','GXP-55001','10.10.10.101','00:0B:82:01:10:01',80,1,'Gerencia','Operativo','Gerencia','2025-03-12','Extensión 1001'),
 ('ENZ-PC-014','PC','Lenovo','ThinkCentre M70q','LNV-M70Q-1414','10.10.10.150',NULL,NULL,2,'Ventas','Averiado','Ventas Riobamba','2023-08-01','No enciende, fuente en revisión')
ON DUPLICATE KEY UPDATE modelo = VALUES(modelo);

INSERT INTO movimientos (equipo_id, codigo, accion, detalle, usuario)
SELECT id, codigo, 'Registro', 'Carga inicial del inventario', 'sistema' FROM equipos
WHERE NOT EXISTS (SELECT 1 FROM movimientos);
