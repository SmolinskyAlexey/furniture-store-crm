class WriteOffsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "writeoffs-page",
            pageKey: "currentWriteOffsPage",
            cacheKey: "writeOffs",
            section: "write_offs",
            rows: data => window.WriteOffsTemplates.renderWriteOffs(data.list)
        });
        this.ready = this.init();
    }
}

window.WriteOffsWizard = WriteOffsWizard;
