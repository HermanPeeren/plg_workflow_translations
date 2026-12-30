/**
 * Sign in to the administrator, once per spec run.
 *
 * The credentials come from `cypress.env.json`, which is git-ignored, and are
 * never written into a spec. `cy.session` caches the cookies, so the login
 * form is filled in once rather than before every test.
 */
Cypress.Commands.add('loginToAdmin', () => {
  const user = Cypress.env('adminUser');
  const password = Cypress.env('adminPassword');

  cy.session(
    ['joomla-admin', user],
    () => {
      cy.visit('/administrator/index.php');

      cy.get('#mod-login-username').type(user);
      cy.get('#mod-login-password').type(password, { log: false });
      cy.get('#btn-login-submit').click();

      cy.get('#sidebarmenu, .header', { timeout: 20000 }).should('exist');
    },
    {
      validate() {
        cy.request('/administrator/index.php').its('status').should('eq', 200);
      },
    },
  );
});

/**
 * Set up the workflows, categories and plugin options the specs need
 * (tools/setup-test-site.php) and yield their IDs.
 */
Cypress.Commands.add('setupSite', () => cy.exec('php tools/setup-test-site.php').then((result) => JSON.parse(result.stdout)));

/**
 * An article's language, stage, "No need for translation" flag and revision copy, read from the database.
 */
Cypress.Commands.add('articleState', (id) => cy.exec(`php tests/cypress/tools/state.php ${id}`).then((result) => JSON.parse(result.stdout)));

/**
 * Run a transition on an article from the Articles list, as its stage dropdown does
 * (articles.runTransition). The list is opened on that article alone, all languages.
 */
Cypress.Commands.add('runTransition', (articleId, transitionId) => {
  cy.visit(`/administrator/index.php?option=com_content&view=articles&filter[search]=id:${articleId}&filter[language]=&filter[published]=`);
  cy.get('#cb0').should('have.value', String(articleId));
  cy.window().then((win) => {
    win.beforeSubmit = true;
    win.document.adminForm.transition_id.value = transitionId;
    win.Joomla.listItemTask('cb0', 'articles.runTransition');
  });
  cy.window({ timeout: 20000 }).should((win) => {
    expect(win.beforeSubmit).to.be.undefined;
    expect(win.document.readyState).to.eq('complete');
  });
  cy.get('#system-message-container .alert-danger, #system-message-container joomla-alert[type="danger"]').should('not.exist');
});

/**
 * Sign in to the administrator in a new session, so the session holds no list filters yet.
 */
Cypress.Commands.add('loginToAdminFresh', () => {
  cy.clearAllCookies();
  cy.visit('/administrator/index.php');
  cy.get('#mod-login-username').type(Cypress.env('adminUser'));
  cy.get('#mod-login-password').type(Cypress.env('adminPassword'), { log: false });
  cy.get('#btn-login-submit').click();
  cy.get('#sidebarmenu, .header', { timeout: 20000 }).should('exist');
});

/**
 * Choose a value in a select, also one that is hidden behind a fancy-select.
 */
Cypress.Commands.add('chooseOption', (selector, value) => {
  cy.get(selector).then(($select) => {
    const select = $select[0];
    const values = [].concat(value).map(String);

    Array.from(select.options).forEach((option) => {
      option.selected = values.includes(option.value);
    });

    select.dispatchEvent(new Event('change', { bubbles: true }));
  });
});

/**
 * Run a toolbar task (article.apply, plugin.save, ...) as the toolbar button does.
 */
Cypress.Commands.add('submitTask', (task) => {
  // Mark this page, so we know when the next one has loaded.
  cy.window().then((win) => {
    win.beforeSubmit = true;
    win.Joomla.submitbutton(task);
  });
  cy.window({ timeout: 20000 }).should((win) => {
    expect(win.beforeSubmit).to.be.undefined;
    expect(win.document.readyState).to.eq('complete');
  });
});

/**
 * The ID of the item in the edit form that is open now.
 */
Cypress.Commands.add('editedId', () => cy.get('#jform_id, input[name="jform[id]"]').first().invoke('val').then((id) => Number(id)));

/**
 * Sign in to the site as the administrator (a Super User).
 */
Cypress.Commands.add('loginToSite', () => {
  cy.session(['joomla-site', Cypress.env('adminUser')], () => {
    cy.visit('/index.php?option=com_users&view=login');
    cy.get('#username').type(Cypress.env('adminUser'));
    cy.get('#password').type(Cypress.env('adminPassword'), { log: false });
    cy.get('#com-users-login__form button[type="submit"]').click();
    cy.get('input[name="task"][value="user.logout"]', { timeout: 20000 }).should('exist');
  });
});
