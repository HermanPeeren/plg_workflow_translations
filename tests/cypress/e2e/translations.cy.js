/**
 * Workflow - Translations and System - Translations on a real site.
 *
 * tools/setup-test-site.php gives the site the guide's Documentation Contributions workflow
 * ("[test]"), with "No need for translation" on its transitions as on the guide: Yes into
 * Draft, Under Review, Rejected and Revision Draft, No on Review → Ready to be Scheduled.
 * Workflow - Revision works in that workflow. Translator Feedback's source language is en-GB.
 */
describe('Workflow - Translations', () => {
  let site;

  before(() => {
    cy.setupSite().then((ids) => {
      site = ids;
    });
  });

  beforeEach(() => {
    cy.loginToAdmin();
  });

  it('adds "No need for translation" to the transition form', () => {
    const id = site.transitions['Submit for review [test]'];

    cy.visit(`/administrator/index.php?option=com_workflow&view=transitions&workflow_id=${site.workflow}&extension=com_content.article`);
    cy.visit(`/administrator/index.php?option=com_workflow&task=transition.edit&id=${id}&workflow_id=${site.workflow}&extension=com_content.article`);

    cy.get('#jform_options_translations_no_need').should('have.value', '1');
    cy.get('#jform_options_translations_no_need option').then(($options) => {
      expect($options.toArray().map((option) => option.value)).to.deep.eq(['', '1', '0']);
    });
    cy.get('#jform_options_translations_no_need option[value=""]').should('have.text', 'Unchanged');

    cy.submitTask('transition.cancel');
  });

  it('switches the flag with the transitions of the pipeline', () => {
    const article = site.articles.draft;

    cy.articleState(article).its('flag').should('eq', null);

    cy.runTransition(article, site.transitions['Submit for review [test]']);
    cy.articleState(article).should((state) => {
      expect(state.stage).to.eq(site.stages['Under Review']);
      expect(state.flag).to.eq(1);
    });

    cy.runTransition(article, site.transitions['Ready to schedule [test]']);
    cy.articleState(article).should((state) => {
      expect(state.stage).to.eq(site.stages['Ready to be Scheduled']);
      expect(state.flag).to.eq(0);
    });

    // "Unchanged" leaves it.
    cy.runTransition(article, site.transitions['Place [test]']);
    cy.articleState(article).should((state) => {
      expect(state.stage).to.eq(site.stages['Placed in Documentation']);
      expect(state.flag).to.eq(0);
    });
  });

  it('marks a revision copy, and the original keeps its own flag', () => {
    const original = site.articles.placed;

    cy.runTransition(original, site.transitions['Start revision [test]']);

    cy.articleState(original).then((state) => {
      expect(state.stage, 'the original stays placed').to.eq(site.stages['Placed in Documentation']);
      expect(state.flag, 'the original keeps "may be translated"').to.eq(0);
      expect(state.copy).to.be.a('number');

      const copy = state.copy;

      cy.articleState(copy).should((copyState) => {
        expect(copyState.stage).to.eq(site.stages['Revision Draft']);
        expect(copyState.flag).to.eq(1);
      });

      cy.runTransition(copy, site.transitions['Submit revision [test]']);
      cy.articleState(copy).its('flag').should('eq', 1);

      cy.runTransition(copy, site.transitions['Approve revision [test]']);

      cy.articleState(copy).should((copyState) => {
        expect(copyState.exists, 'the approved copy is gone').to.eq(false);
        expect(copyState.flag, 'and so is its queue row').to.eq(null);
      });
      cy.articleState(original).should((originalState) => {
        expect(originalState.copy).to.eq(null);
        expect(originalState.flag).to.eq(0);
      });
    });
  });

  /**
   * A new article in the given category and language, saved with "Save"; yields its ID.
   */
  const newArticle = (title, catid) => {
    cy.visit('/administrator/index.php?option=com_content&task=article.add');
    cy.get('#jform_title').type(title);
    cy.chooseOption('#jform_catid', catid);
    cy.chooseOption('#jform_language', 'en-GB');
    cy.submitTask('article.apply');
    cy.get('#system-message-container').should('contain.text', 'Article saved');

    return cy.editedId();
  };

  it('makes a new article in the Documentation workflow "no need for translation"', () => {
    newArticle(`New draft ${Date.now()} [test]`, site.categories.Pipeline).then((id) => {
      cy.articleState(id).should((state) => {
        expect(state.stage).to.eq(site.stages.Draft);
        expect(state.flag).to.eq(1);
      });
    });
    cy.submitTask('article.cancel');
  });

  it('leaves a new article in another workflow alone', () => {
    // Uncategorised (2) uses the Basic Workflow.
    newArticle(`New general ${Date.now()} [test]`, 2).then((id) => {
      cy.articleState(id).its('flag').should('eq', null);
    });
    cy.submitTask('article.cancel');
  });

  it('makes the transition and warns when the flag cannot be written', () => {
    const article = site.articles.draft;

    cy.exec('php tests/cypress/tools/queue-table.php block');

    cy.runTransition(article, site.transitions['Reject [test]']);
    cy.get('#system-message-container').should('contain.text', 'could not be set');
    cy.get('#system-message-container').should('not.contain.text', 'Blocked for the test');
    cy.articleState(article).should((state) => {
      expect(state.stage).to.eq(site.stages.Rejected);
      // Unchanged: the article was made "may be translated" by the pipeline test above.
      expect(state.flag).to.eq(0);
    });
  });

  afterEach(() => {
    cy.exec('php tests/cypress/tools/queue-table.php unblock');
  });
});

describe('System - Translations', () => {
  before(() => {
    cy.setupSite();
  });

  it('opens the Articles list in the source language, and a cleared filter stays cleared', () => {
    cy.loginToAdminFresh();

    cy.visit('/administrator/index.php?option=com_content&view=articles');
    cy.get('#filter_language').should('have.value', 'en-GB');
    cy.get('#articleList').should('contain.text', 'Draft article [test]');
    cy.get('#articleList').should('not.contain.text', 'Nederlands artikel [test]');

    cy.get('.js-stools-btn-clear').first().click();
    cy.get('#articleList', { timeout: 20000 }).should('contain.text', 'Nederlands artikel [test]');

    cy.visit('/administrator/index.php?option=com_content&view=articles');
    cy.get('#filter_language').should('have.value', '');
    cy.get('#articleList').should('contain.text', 'Nederlands artikel [test]');
  });
});
