// Uses submission 4 and author cmontgomerie from the PKP publicknowledge dataset.
const journal = '/index.php/publicknowledge';
const api = journal + '/api/v1';
const title = 'Computer Skill Requirements for New and Existing Teachers';
const label = 'Return for corrections';
const submissionId = 4;
const reason = 'Please verify the manuscript metadata.';
const coverNote = 'Thank you for considering this submission.';

function editorialStats() {
    return cy.request(api + '/stats/editorial').its('body').then((metrics) => {
        const values = Object.fromEntries(metrics.map(({key, value}) => [key, Number(value)]));
        expect(values.submissionsReceived).to.be.an('number').and.not.be.NaN;
        expect(values.submissionsDeclinedDeskReject).to.be.an('number').and.not.be.NaN;
        return [values.submissionsReceived, values.submissionsDeclinedDeskReject];
    });
}

function completeSubmission(commentsForTheEditor) {
    for (const step of ['files', 'contributors', 'editors', 'review']) {
        const savingCoverNote = step === 'review' && commentsForTheEditor;
        if (savingCoverNote) {
            cy.intercept({method: /^(POST|PUT)$/, pathname: '**/submissions/' + submissionId}).as('saveCoverNote');
            cy.setTinyMceContent('commentsForTheEditors-commentsForTheEditors-control', commentsForTheEditor);
        }
        cy.get('.submissionWizard__footer').contains('button', 'Continue').click();
        if (savingCoverNote) {
            cy.wait('@saveCoverNote').its('response.statusCode').should('eq', 200);
        }
        cy.location('hash').should('eq', '#' + step);
    }
    cy.get('.submissionWizard__footer').contains('button', 'Submit').click();
    cy.get('[role=dialog]').contains('button', 'Submit').click();
    cy.contains('h1', 'Submission complete').should('be.visible');
}

function coverNoteDiscussions() {
    return cy.contains('h4', 'Pre-Review Discussions')
        .parents('.pkp_controllers_grid')
        .find('a:contains("Comments for the Editor")');
}

function composeCorrections() {
    cy.get('#notifyAuthors-subject').should('have.value', 'Your submission was returned for corrections');
    cy.get('.composer__loadingTemplateMask').should('not.exist');
    cy.get('#return-submission [name=email]').should(($field) => {
        expect(JSON.parse($field.val()).body).to.include('Corrections requested');
    });
    cy.get('#notifyAuthors-body-control_ifr').its('0.contentDocument.body')
        .should('contain.text', 'Corrections requested')
        .then(cy.wrap).type('{ctrl+end}{enter}' + reason);
    cy.get('#return-submission [name=email]').should(($field) => {
        expect(JSON.parse($field.val()).body).to.include(reason);
    }).invoke('val').as('email', {type: 'static'});
}

function returnAndReopenAuthorDraft() {
    cy.visit(journal + '/en/dashboard/editorial?workflowSubmissionId=' + submissionId);
    cy.contains('a', label).click();
    cy.get('#notifyAuthors-subject').should('have.value', 'Your submission was returned for corrections')
        .clear().type('Skipped correction email');
    cy.contains('button', 'Skip this email').click();
    cy.contains('no email will be sent').should('be.visible');
    cy.contains('button', "Don't skip this email").click();
    cy.get('#notifyAuthors-subject').should('have.value', 'Skipped correction email').clear();
    cy.contains('button', 'Skip this email').click();
    cy.get('#return-submission [name=email]').should('have.value', 'skip');
    const inbox = Cypress.env('MAILPIT_URL') + '/api/v1/messages';
    cy.request(inbox).its('body.total').then((before) => {
        cy.get('#return-submission').contains('button', label).click();
        cy.location('pathname').should('include', '/dashboard/editorial');
        cy.request(inbox).its('body.total').should('eq', before);
    });
    cy.logout();
    cy.login('cmontgomerie', null, 'publicknowledge');
    cy.location('pathname').should('include', '/dashboard/mySubmissions');
    cy.visit(journal + '/en/submission?id=' + submissionId);
    cy.contains('h1', 'Make a Submission: Details').should('be.visible');
}

describe('Return a manuscript before review', function () {
    it('reopens the same submission for its submitting author and removes it from received statistics', function () {
        cy.login('dbarnes', null, 'publicknowledge');
        cy.location('pathname').should('include', '/dashboard/editorial');
        cy.visit(journal + '/en/management/settings/website');
        cy.get('#plugins-button').click();
        cy.contains('tr', 'Return Submissions for Corrections').find('input[type=checkbox]').then(($checkbox) => {
            if (!$checkbox.prop('checked')) {
                cy.intercept('POST', '**/settings-plugin-grid/enable*').as('enablePlugin');
                cy.wrap($checkbox).check();
                cy.wait('@enablePlugin').its('response.body.status').should('eq', true);
                cy.contains('tr', 'Return Submissions for Corrections').find('input[type=checkbox]').should('be.checked');
            }
        });

        editorialStats().as('beforeReturn');
        cy.request(api + '/submissions/' + submissionId).its('body').as('receivedSubmission');
        cy.visit(journal + '/en/dashboard/editorial?workflowSubmissionId=' + submissionId);
        cy.get('[data-cy=workflow-action-items]').within(() => {
            cy.contains('button', 'Decline Submission').should('be.visible');
            cy.contains('a', label).click();
        });
        cy.contains('.app__page--decision .app__pageHeading', label).should('be.visible');
        cy.contains('.app__breadcrumbs a', title).should('be.visible');
        cy.contains('h2', 'Notify Authors').should('be.visible');
        cy.get('#return-submission').within(() => {
            cy.contains('a', 'Cancel').click();
        });
        cy.location('pathname').should('include', '/dashboard/editorial');
        cy.get('[data-cy=workflow-action-items]').contains('a', label).click();
        cy.get('#return-submission').then(($form) => {
            cy.wrap($form.attr('action')).as('returnUrl');
            cy.wrap($form.find('[name=csrfToken]').val(), {log: false}).as('editorToken');
            cy.wrap($form.find('[name=revision]').val()).as('revision');
        });

        // An invalid form session or missing instructions cannot return a submission.
        cy.get('@returnUrl').then((url) => {
            cy.request({method: 'POST', url, form: true, body: {reason}, failOnStatusCode: false, log: false})
                .its('status').should('eq', 403);
            cy.get('@editorToken').then((csrfToken) => {
                cy.request({
                    method: 'POST', url, form: true, body: {csrfToken, reason: ' '},
                    failOnStatusCode: false, log: false,
                }).its('status').should('eq', 400);
            });
        });

        composeCorrections();
        cy.get('#return-submission').contains('button', label).click();
        cy.location('pathname').should('not.include', '/returnsubmission/');
        cy.get('@receivedSubmission').then((original) => {
            cy.request(api + '/submissions/' + submissionId).its('body').should((draft) => {
                expect(draft.id).eq(original.id);
                expect(draft.currentPublicationId).eq(original.currentPublicationId);
                expect(draft.submissionProgress).to.be.ok;
                expect(draft.dateSubmitted).to.be.null;
            });
        });
        cy.get('@beforeReturn').then(([received, deskRejected]) => {
            editorialStats().should('deep.equal', [received - 1, deskRejected]);
        });

        // Repeating the editorial action leaves the manuscript in its existing draft.
        cy.get('@returnUrl').then((url) => cy.get('@editorToken').then((csrfToken) => {
            cy.get('@revision').then((revision) => cy.get('@email').then((email) => {
                cy.request({
                    method: 'POST', url, form: true, body: {csrfToken, email, revision},
                    failOnStatusCode: false, log: false,
                }).its('status').should('eq', 409);
            }));
        }));

        const mailpitUrl = Cypress.env('MAILPIT_URL');
        cy.request(mailpitUrl + '/api/v1/search?query=subject:returned').its('body.messages')
            .then((messages) => {
                const matching = messages.filter((message) => message.To.some(({Address}) =>
                    Address === 'cmontgomerie@mailinator.com'));
                expect(matching).to.have.length(1);
                return cy.request(mailpitUrl + '/api/v1/message/' + matching[0].ID);
            })
            .its('body.HTML').should('include', reason)
            .then((html) => {
                const message = new DOMParser().parseFromString(html, 'text/html');
                const link = message.querySelector('a[href*="/submission?"]');
                expect(link).to.not.equal(null);
                expect(new URL(link.href).searchParams.get('id')).to.equal(String(submissionId));
                expect(link.textContent).to.equal(link.href);
            });

        cy.logout();
        cy.login('cmontgomerie', null, 'publicknowledge');
        cy.location('pathname').should('include', '/dashboard/mySubmissions');
        cy.get('@returnUrl').then((url) => {
            cy.request({url, followRedirect: false, failOnStatusCode: false}).its('status').should('eq', 404);
        });

        cy.visit(journal + '/en/submission?id=' + submissionId);
        cy.contains('h1', 'Make a Submission: Details').should('be.visible');
        cy.get('.submissionWizard__submissionDetails').should('contain', title);

        completeSubmission(coverNote);
        cy.contains('a', 'Review this submission').click();
        coverNoteDiscussions().should('have.length', 1);
        cy.logout();
        cy.login('dbarnes', null, 'publicknowledge');
        cy.location('pathname').should('include', '/dashboard/editorial');
        cy.get('@receivedSubmission').then((original) => {
            cy.request(api + '/submissions/' + submissionId).its('body').should((resubmitted) => {
                expect(resubmitted.id).eq(original.id);
                expect(resubmitted.currentPublicationId).eq(original.currentPublicationId);
                expect(Date.parse(resubmitted.dateSubmitted)).to.be.greaterThan(Date.parse(original.dateSubmitted));
            });
        });
        cy.get('@beforeReturn').then((values) => {
            editorialStats().should('deep.equal', values);
        });

        // Returning and resubmitting the same cover note keeps its existing discussion.
        returnAndReopenAuthorDraft();
        completeSubmission();
        cy.contains('a', 'Review this submission').click();
        coverNoteDiscussions().should('have.length', 1).click();
        cy.get('#queryNotesGrid .gridCellContainer').should('contain', coverNote);

        // A revised cover note opens a new discussion and preserves the previous one.
        cy.logout();
        cy.login('dbarnes', null, 'publicknowledge');
        cy.location('pathname').should('include', '/dashboard/editorial');
        returnAndReopenAuthorDraft();
        const revisedCoverNote = 'I have addressed the editor’s requested changes.';
        completeSubmission(revisedCoverNote);
        cy.contains('a', 'Review this submission').click();
        coverNoteDiscussions().should('have.length', 2).last().click();
        cy.get('#queryNotesGrid .gridCellContainer').should('contain', revisedCoverNote);
    });
});
