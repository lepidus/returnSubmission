**English** | [Português Brasileiro](/docs/README-pt_BR.md) | [Español](/docs/README-es.md)

# Return Submissions for Corrections

This Open Journal Systems (OJS) plugin lets editors return a submission to the submitting author so they can correct files or metadata before peer review.

## Compatibility

Use the `main` branch for OJS 3.5 and the `stable-3_3_0` branch for OJS 3.3.

## Installation

1. In the journal dashboard, go to **Settings > Website > Plugins > Upload A New Plugin**.
2. Select the `returnSubmission.tar.gz` package for your version of OJS and click **Save**.
3. Under **Installed Plugins**, enable **Return Submissions for Corrections** for each journal where you want to make the action available.

To install from source, place the plugin in `plugins/generic/returnSubmission` and run the following command from the OJS root directory to register the installation. Then enable the plugin in the journal.

```sh
php lib/pkp/tools/installPluginVersion.php plugins/generic/returnSubmission/version.xml
```

## Usage

1. In the **Submission** stage, select **Return for corrections**.

   ![Return for corrections in the editorial actions](docs/images/return-action.png)

2. Describe the requested changes in the email to the authors or select **Skip this email** to return the submission without sending the email.

   ![Confirmation screen with the email to the authors](docs/images/return-mail.png)

3. Confirm the return. The author can then make corrections and resubmit.

## Tests

Run the commands from the OJS root directory with the plugin installed in `plugins/generic/returnSubmission`.

### Unit tests

```sh
lib/pkp/lib/vendor/bin/phpunit -c lib/pkp/tests/phpunit.xml --no-coverage \
  plugins/generic/returnSubmission/tests
```

### Integration tests

Use a test installation with PKP’s `publicknowledge` dataset and configure OJS to send email to Mailpit. Provide Cypress with the HTTP URL of Mailpit.

```sh
CYPRESS_MAILPIT_URL=http://127.0.0.1:8025 npx cypress run \
  --config specPattern=plugins/generic/returnSubmission/cypress/tests/ReturnSubmission.cy.js
```

## Credits

This plugin was sponsored by Scientific Electronic Library Online (SciELO) and by REGEPE, a journal published by the Associação Nacional de Estudos em Empreendedorismo e Gestão de Pequenas Empresas (ANEGEPE).

Developed by Lepidus Tecnologia.
