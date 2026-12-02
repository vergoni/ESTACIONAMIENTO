USE oni_park;
INSERT IGNORE INTO roles (nombre) VALUES ('Administrador');
INSERT INTO usuarios (id_rol,nombre,usuario,contrasena,estado)
SELECT id_rol,'Administrador General','admin','$2y$12$bUhPHiNWTdTJTRnl51JATeH1EmeMvhkTDxOFCDSXxs67/kGrlFU5.','Activo' FROM roles WHERE nombre='Administrador'
ON DUPLICATE KEY UPDATE id_rol=VALUES(id_rol), contrasena=VALUES(contrasena), estado='Activo';
