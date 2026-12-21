/**
 * Categories of translations get their own workflow, and Repair Translations puts back what
 * went wrong before.
 *
 * tools/setup-test-site.php sets the Workflow for Translations of System - Translations to the
 * Basic Workflow (1), and builds what happened on the guide: a Dutch "Publiek [test]" without a
 * workflow of its own under "Documentation [test]", so it inherits the Documentation
 * workflow, and a Dutch translation in the English "Draft en-GB [test]", in the Draft stage.
 */
describe('Workflow for Translations', () => {
  let site;

  before(() => {
    cy.setupSite().then((ids) => {
      site = ids;
    });
  });

  beforeEach(() => {
    cy.loginToAdmin();
  });

  const saveCategory = (title, language, workflow) => {
    cy.visit('/administrator/index.php?option=com_categories&task=category.add&extension=com_content');
    cy.get('#jform_title').type(title);
    cy.chooseOption('#jform_language', language);

    if (workflow !== undefined) {
      cy.chooseOption('#jform_params_workflow_id', workflow);
    }

    cy.submitTask('category.save');
    cy.get('#system-message-container').should('contain', 'Category saved');
  };

  const category = (title) => cy.exec(`php tests/cypress/tools/category.php "${title}"`).then((result) => JSON.parse(result.stdout));

  it('gives a new category in a translation language the Workflow for Translations', () => {
    saveCategory('Dutch saved [test]', 'nl-NL');
    category('Dutch saved [test]').should((saved) => {
      expect(saved.language).to.eq('nl-NL');
      expect(saved.workflow).to.eq('1');
    });
  });

  it('leaves a category in the source language, and one that names a workflow', () => {
    saveCategory('English saved [test]', 'en-GB');
    category('English saved [test]').its('workflow').should('eq', 'use_default');

    saveCategory('Dutch own workflow saved [test]', 'nl-NL', String(site.workflow));
    category('Dutch own workflow saved [test]').its('workflow').should('eq', String(site.workflow));
  });

  it('repairs a translation in a category of the source language, after a dry run', () => {
    const translation = site.articles.translation;

    cy.articleState(translation).then((before) => {
      expect(before.category).to.eq(site.categories['Draft en-GB']);
      expect(before.stage).to.eq(site.stages.Draft);

      // The task type is offered; its form has the dry run on.
      cy.visit('/administrator/index.php?option=com_scheduler&view=select&layout=default');
      cy.contains('a', 'Workflow - Translations: Repair Translations').click();
      cy.get('#jform_title').type('Repair translations [test]');
      cy.chooseOption('#jform_execution_rules_rule_type', 'manual');
      cy.get('input[name="jform[params][dry_run]"]:checked').should('have.value', '1');
      cy.get('#jform_params_time_budget').should('have.value', '20');
      cy.submitTask('task.apply');
      cy.editedId().then((taskId) => {
        cy.exec(`php joomla/cli/joomla.php scheduler:run --id=${taskId}`);
        cy.articleState(translation).its('category').should('eq', site.categories['Draft en-GB']);
        category('Publiek [test]').its('workflow').should('eq', null);

        // For real.
        cy.get('input[name="jform[params][dry_run]"][value="0"]').check({ force: true });
        cy.submitTask('task.apply');
        cy.exec(`php joomla/cli/joomla.php scheduler:run --id=${taskId}`);

        category('Publiek [test]').its('workflow').should('eq', '1');
        cy.articleState(translation).should((after) => {
          expect(after.category).to.eq(site.categories.Publiek);
          expect(after.stage).to.eq(site.basicStage);
          expect(after.modified, 'not saved again').to.eq(before.modified);
          expect(after.version, 'no new version').to.eq(before.version);
        });

        cy.articleState(site.articles.source).its('category').should('eq', site.categories['Public en-GB']);
        cy.submitTask('task.cancel');
      });
    });
  });
});
