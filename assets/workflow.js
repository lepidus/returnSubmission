(() => {
    const settings = window.returnSubmission;
    const {h, resolveComponent} = pkp.modules.vue;

    pkp.registry.registerComponent('ReturnSubmissionAction', {
        props: ['url'],
        setup(props) {
            const Button = resolveComponent('PkpButton');
            return () => h(Button, {element: 'a', href: props.url, isSecondary: true}, () => settings.label);
        },
    });

    pkp.registry.storeExtend('workflow', ({store}) => {
        store.extender.extendFn('getActionItems', (items, {selectedMenuState, submission}) => {
            if (!submission || selectedMenuState.primaryMenuItem !== 'workflow' ||
                selectedMenuState.stageId !== settings.stageId ||
                submission.stageId !== settings.stageId || submission.status !== settings.queued ||
                submission.submissionProgress || !submission.dateSubmitted || submission.reviewRounds?.length) {
                return items;
            }

            const stage = submission.stages.find(({id}) => id === settings.stageId);
            const editorRoles = stage?.currentUserAssignedRoles || [];
            const canDecide = (settings.manager && editorRoles.includes(settings.managerRole) ||
                editorRoles.includes(settings.subEditorRole)) &&
                (!stage?.currentUserCanRecommendOnly || stage.isCurrentUserDecidingEditor);
            if (!canDecide) {
                return items;
            }

            return [...items, {
                component: 'ReturnSubmissionAction',
                props: {url: settings.url.replace('__submissionId__', encodeURIComponent(submission.id))},
            }];
        });
    });
})();
