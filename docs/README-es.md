[English](/README.md) | [Português Brasileiro](/docs/README-pt_BR.md) | **Español**

# Devolución de envíos para su corrección

Este plugin para Open Journal Systems (OJS) permite al equipo editorial devolver un envío a la persona que lo realizó para que corrija los archivos o los metadatos antes de la evaluación.

## Compatibilidad

Utilice la rama `main` para OJS 3.5 y la rama `stable-3_3_0` para OJS 3.3.

## Instalación

1. En el panel de la revista, vaya a **Ajustes > Sitio web > Módulos > Subir un nuevo módulo**.
2. Seleccione el paquete `returnSubmission.tar.gz` compatible con su versión de OJS y haga clic en **Guardar**.
3. En **Módulos instalados**, active **Devolución de envíos para correcciones** en cada revista en la que desee ofrecer esta opción.

Para instalar el plugin desde el código fuente, colóquelo en `plugins/generic/returnSubmission` y ejecute el siguiente comando desde el directorio raíz de OJS para registrar la instalación. A continuación, active el plugin en la revista.

```sh
php lib/pkp/tools/installPluginVersion.php plugins/generic/returnSubmission/version.xml
```

## Instrucciones de uso

1. En la etapa **Envío**, seleccione **Devolver para correcciones**.

   ![Botón Devolver para correcciones en las acciones editoriales](images/return-es-action.png)

2. Describa los ajustes necesarios en el correo dirigido a los autores o seleccione **Omitir este correo electrónico** para devolver el envío sin enviar el mensaje.

   ![Pantalla de confirmación con el correo a los autores](images/return-es-mail.png)

3. Confirme la devolución. La persona que realizó el envío podrá corregirlo y volver a presentarlo.

## Pruebas

Ejecute los comandos desde el directorio raíz de OJS con el plugin instalado en `plugins/generic/returnSubmission`.

### Pruebas unitarias

```sh
lib/pkp/lib/vendor/bin/phpunit -c lib/pkp/tests/phpunit.xml --no-coverage \
  plugins/generic/returnSubmission/tests
```

### Pruebas de integración

Utilice una instalación de prueba con el conjunto de datos `publicknowledge` de PKP y configure OJS para enviar correos electrónicos a Mailpit. Indique a Cypress la URL HTTP de Mailpit.

```sh
CYPRESS_MAILPIT_URL=http://127.0.0.1:8025 npx cypress run \
  --config specPattern=plugins/generic/returnSubmission/cypress/tests/ReturnSubmission.cy.js
```

## Créditos

Este plugin fue patrocinado por Scientific Electronic Library Online (SciELO) y por la revista REGEPE, de la Associação Nacional de Estudos em Empreendedorismo e Gestão de Pequenas Empresas (ANEGEPE).

Desarrollado por Lepidus Tecnologia.
