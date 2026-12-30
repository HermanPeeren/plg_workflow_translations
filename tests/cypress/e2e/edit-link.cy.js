/**
 * System - Translations: a translation shows no Edit link on the site, also not to a Super
 * User. Articles in the source language and for all languages keep core's link.
 */
describe('The Edit link of translations', () => {
  let site;

  const option = (value) => cy.exec(`php tests/cypress/tools/option.php hide_translation_edit_link ${value}`);
  const openArticle = (id, title, lang = 'en') => {
    cy.visit(`/index.php?option=com_content&view=article&id=${id}&catid=2&lang=${lang}`);
    cy.contains('h1, h2', title).should('exist');
  };

  before(() => {
    cy.setupSite().then((ids) => {
      site = ids;
    });
  });

  beforeEach(() => {
    cy.loginToSite();
  });

  after(() => {
    option(1);
  });

  it('is there without the option', () => {
    option(0);
    openArticle(site.articles.dutch, 'Nederlands artikel [test]', 'nl');
    cy.get('.icons .icon-edit').should('exist');
  });

  it('is gone from a translation, for a Super User too', () => {
    option(1);
    openArticle(site.articles.dutch, 'Nederlands artikel [test]', 'nl');
    // In the article: modules have an edit button of their own, for who may edit modules.
    cy.get('.com-content-article').should('exist').find('.icon-edit').should('not.exist');
    cy.get('.plg-workflow-revision').should('not.exist');
  });

  it('stays at an article in the source language and at one for all languages', () => {
    openArticle(site.articles.general, 'General article [test]');
    cy.get('.icons .icon-edit').should('exist');
    openArticle(site.articles.all, 'All languages article [test]');
    cy.get('.icons .icon-edit').should('exist');
  });

  it('is gone from a translation in a category blog', () => {
    const blog = '/index.php?option=com_content&view=category&layout=blog&id=2&lang=nl';

    option(0);
    cy.visit(blog);
    cy.contains('.blog-item, .item-content', 'Nederlands artikel [test]').find('.icon-edit').should('exist');
    option(1);
    cy.visit(blog);
    cy.contains('.blog-item, .item-content', 'Nederlands artikel [test]').find('.icon-edit').should('not.exist');
  });

  it('stays in a category blog at an article in the source language', () => {
    cy.visit('/index.php?option=com_content&view=category&layout=blog&id=2&lang=en');
    cy.contains('.blog-item, .item-content', 'General article [test]').find('.icon-edit').should('exist');
  });
});
