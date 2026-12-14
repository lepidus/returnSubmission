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

1. In the editorial dashboard, open a submission that is still in the **Submission** stage.
2. Select **Return for corrections**. Edit the message and keep the `{$submissionWizardUrl}` variable so the email includes the resubmission link. To return the submission without notifying the authors, select **Skip this email**.
3. Confirm the return. If you send the email, OJS notifies the authors assigned to the stage and follows the journal’s settings for notifying other authors. The submitting author can correct the metadata or files and resubmit the same submission.

Journal editors and section editors assigned to the submission can use this action according to their editorial permissions. They can return a submission only before the first editorial decision or the start of the first review round. The plugin blocks returns if the section is inactive or restricted to editors.

OJS keeps the same submission record, files, and metadata. The editorial history records the previous submission date. If sent, the message appears in the email log. While the submission is a draft, OJS excludes it from the count of submissions received. When the author completes the form again, OJS counts the submission in the period when it was resubmitted. Standard OJS permissions for deleting drafts apply.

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
