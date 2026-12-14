[English](/README.md) | [Português Brasileiro](/docs/README-pt_BR.md) | **Español**

# Devolución de envíos para su corrección

Este plugin para Open Journal Systems (OJS) permite al equipo editorial devolver un envío a la persona que lo realizó para que corrija los archivos o los metadatos antes de la evaluación.

## Compatibilidad

Utilice la rama `main` para OJS 3.5 y la rama `stable-3_3_0` para OJS 3.3.

## Instalación

1. En el panel de la revista, vaya a **Ajustes > Sitio web > Módulos > Subir un nuevo módulo**.
2. Seleccione el paquete `returnSubmission.tar.gz` compatible con su versión de OJS y haga clic en **Guardar**.
3. En **Módulos instalados**, active **Return Submissions for Corrections** en cada revista en la que desee ofrecer esta opción.

Para instalar el plugin desde el código fuente, colóquelo en `plugins/generic/returnSubmission` y ejecute el siguiente comando desde el directorio raíz de OJS para registrar la instalación. A continuación, active el plugin en la revista.

```sh
php lib/pkp/tools/installPluginVersion.php plugins/generic/returnSubmission/version.xml
```

## Instrucciones de uso

1. En el panel editorial, abra un envío que aún se encuentre en la etapa **Envío**.
2. Entre las acciones editoriales, seleccione **Return for corrections** (devolver para su corrección), complete el campo **Corrections requested** (correcciones solicitadas) y confirme la devolución.
3. La persona que realizó el envío recibirá un correo electrónico con las instrucciones y un enlace para volver a abrir el formulario. Una vez corregidos los metadatos o los archivos, podrá volver a presentar el mismo envío.

Los editores de la revista y los editores de sección responsables del envío pueden usar esta opción según sus permisos editoriales. Solo pueden devolver el envío antes de que se registre la primera decisión editorial o se inicie la primera ronda de evaluación. El plugin bloquea la devolución si la sección está inactiva o restringida a editores.

OJS conserva el mismo registro, los archivos y los metadatos. El historial editorial guarda las instrucciones y la fecha del envío anterior. Mientras el envío sea un borrador, OJS lo excluye del total de envíos recibidos. Cuando la persona vuelve a completar el formulario, OJS contabiliza el envío en el período de la nueva presentación. Se aplican los permisos habituales de OJS para eliminar borradores.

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
