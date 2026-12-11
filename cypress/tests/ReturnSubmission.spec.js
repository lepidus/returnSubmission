// Uses submission 4 and author cmontgomerie from the PKP publicknowledge dataset.
const journal = '/index.php/publicknowledge';
const api = journal + '/api/v1';
const title = 'Computer Skill Requirements for New and Existing Teachers';
const label = 'Return for corrections';
const submissionId = 4;
const reason = 'Please verify the manuscript metadata.';

function requestFromBrowser(url, body) {
    return cy.window().then((win) => win.fetch(url, body ? {
        method: 'POST',
        body: new URLSearchParams(body),
    } : {}));
}

function editorialStats() {
    return requestFromBrowser(api + '/stats/editorial').then((response) => response.json()).then((metrics) => {
        const values = Object.fromEntries(metrics.map(({key, value}) => [key, Number(value)]));
        expect(values.submissionsReceived).to.be.an('number').and.not.be.NaN;
        expect(values.submissionsDeclinedDeskReject).to.be.an('number').and.not.be.NaN;
        return [values.submissionsReceived, values.submissionsDeclinedDeskReject];
    });
}

describe('Return a manuscript before review', function () {
    it('reopens the same submission for its submitting author and removes it from received statistics', function () {
        cy.login('dbarnes', null, 'publicknowledge');
        cy.visit(journal + '/management/settings/website');
        cy.get('#plugins-button').click();
        cy.contains('tr', 'Return Submissions for Corrections').find('input[type=checkbox]').then(($checkbox) => {
            if (!$checkbox.prop('checked')) {
                cy.server();
                cy.route('POST', '**/settings-plugin-grid/enable*').as('enablePlugin');
                cy.wrap($checkbox).check();
                cy.wait('@enablePlugin').its('response.body.status').should('eq', true);
                cy.reload();
            }
        });

        editorialStats().as('beforeReturn');
        cy.visit(journal + '/workflow/index/' + submissionId + '/1');
        cy.get('ul.pkp_workflow_decisions:visible').within(() => {
            cy.contains('a', 'Decline Submission').should('be.visible');
            cy.contains('a', label).click();
        });
        cy.contains('h1', label).should('be.visible');
        cy.contains(title).should('be.visible');
        cy.get('form:has(#return-submission-reason)').then(($form) => {
            cy.wrap($form.attr('action')).as('returnUrl');
            cy.wrap($form.find('[name=csrfToken]').val(), {log: false}).as('editorToken');
            cy.wrap($form.find('[name=revision]').val()).as('revision');
        });

        // An invalid form session or missing instructions cannot return a submission.
        cy.get('@returnUrl').then((url) => {
            requestFromBrowser(url, {reason}).its('status').should('eq', 403);
            cy.get('@editorToken').then((csrfToken) => {
                requestFromBrowser(url, {csrfToken, reason: ' '}).its('status').should('eq', 400);
            });
        });

        cy.get('#return-submission-reason').type(reason);
        cy.get('form:has(#return-submission-reason)').contains('button', label).click();
        cy.location('pathname').should('not.include', '/returnsubmission/');
        cy.get('@beforeReturn').then(([received, deskRejected]) => {
            editorialStats().should('deep.equal', [received - 1, deskRejected]);
        });

        // Repeating the editorial action leaves the manuscript in its existing draft.
        cy.get('@returnUrl').then((url) => cy.get('@editorToken').then((csrfToken) => {
            cy.get('@revision').then((revision) => {
                requestFromBrowser(url, {csrfToken, reason, revision}).its('status').should('eq', 409);
            });
        }));

        const mailpitUrl = Cypress.env('MAILPIT_URL');
        cy.request(mailpitUrl + '/api/v1/search?query=subject:returned').its('body.messages')
            .then((messages) => {
                const matching = messages.filter((message) => message.To.some(({Address}) =>
                    Address === 'cmontgomerie@mailinator.com'));
                expect(matching).to.have.length(1);
                return cy.request(mailpitUrl + '/api/v1/message/' + matching[0].ID);
            })
            .its('body.Text').should('include', reason)
            .and('include', '/submission');

        cy.logout();
        cy.login('cmontgomerie', null, 'publicknowledge');
        cy.get('@returnUrl').then((url) => {
            requestFromBrowser(url).its('status').should('eq', 404);
        });

        cy.visit(journal + '/submission/wizard/4?submissionId=' + submissionId);
        cy.get('#submitStep4Form [name=submissionId]').should('have.value', String(submissionId));
        cy.get('#submitStep4Form').contains('button', 'Finish Submission').click();
        cy.get('button.pkpModalConfirmButton').click();
        cy.contains('h2', 'Submission complete').should('be.visible');
        cy.logout();
        cy.login('dbarnes', null, 'publicknowledge');
        cy.visit(journal + '/workflow/index/' + submissionId + '/1');
        cy.contains(title).should('be.visible');
        cy.get('@beforeReturn').then((values) => {
            editorialStats().should('deep.equal', values);
        });
    });
});
