-- Ejecutar una sola vez. Las sedes actuales pueden continuar sin dirección.
ALTER TABLE sedes_empresa ADD direccion VARCHAR(250) NULL;

-- Cada cambio guarda una versión nueva para conservar los documentos anteriores.
CREATE TABLE plantilla_cotizacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(250), ruc VARCHAR(11), direccion VARCHAR(250),
    correo VARCHAR(254), telefono VARCHAR(32),
    color_encabezado CHAR(7), color_fila CHAR(7), tamano_letra INT,
    gastos_generales DECIMAL(5,2),
    proporciona_empresa TEXT, proporciona_cliente TEXT, observaciones TEXT, despedida TEXT,
    logo MEDIUMTEXT, firma MEDIUMTEXT, homologacion MEDIUMTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- El primer registro reproduce la plantilla que ya se usaba en SIGA.
INSERT INTO plantilla_cotizacion (razon_social, ruc, direccion, correo, telefono, color_encabezado, color_fila, tamano_letra, gastos_generales, proporciona_empresa, proporciona_cliente, observaciones, despedida, logo, firma, homologacion)
VALUES ('Servicios y Mantenimiento EL’ENMOLL E.I.R.L.', '20539782402',
'Calle Saénz Peña Mz 65 Lt 10, Razurí, Ascope, La Libertad', 'serviciosellen_@hotmail.com', '981398147',
'#204e75', '#dae5f6', 10, 10,
'Materiales, equipos, personal calificado y capacitado en seguridad industrial.',
'Ambiente, energía eléctrica para dicho trabajo.',
'Todo servicio que no esté contemplado en la presente cotización será considerado como adicional previa coordinación con el área correspondiente.',
'Quedamos a su disposición para atender sus órdenes de manera inmediata.',
'/SIGA/img/empresa.jpg', '/SIGA/img/firma.png', '/SIGA/img/homologacion.png');

ALTER TABLE cotizaciones ADD plantilla_id INT NOT NULL DEFAULT 1,
    ADD CONSTRAINT fk_cotizacion_plantilla FOREIGN KEY (plantilla_id) REFERENCES plantilla_cotizacion(id);
