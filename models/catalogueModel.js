var CatalogueModel = {
    key: "catalogueItems",

    getAll: function () {
        return Store.getAll(this.key);
    },

    create: function (item) {
        return Store.add(this.key, item);
    },

    update: function (id, updates) {
        return Store.update(this.key, id, updates);
    },

    remove: function (id) {
        return Store.remove(this.key, id);
    },

    seed: function (defaults) {
        var items = this.getAll();
        if (items.length === 0) {
            Store.saveAll(this.key, defaults);
        }
    }
};
