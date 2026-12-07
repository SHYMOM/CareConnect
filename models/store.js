var Store = {
    getAll: function (key) {
        var data = localStorage.getItem(key);
        if (!data) {
            return [];
        }
        return JSON.parse(data);
    },

    saveAll: function (key, items) {
        localStorage.setItem(key, JSON.stringify(items));
    },

    nextId: function (key) {
        var items = this.getAll(key);
        var maxId = 0;
        for (var i = 0; i < items.length; i++) {
            if (items[i].id > maxId) {
                maxId = items[i].id;
            }
        }
        return maxId + 1;
    },

    add: function (key, item) {
        var items = this.getAll(key);
        item.id = this.nextId(key);
        items.push(item);
        this.saveAll(key, items);
        return item;
    },

    update: function (key, id, updates) {
        var items = this.getAll(key);
        for (var i = 0; i < items.length; i++) {
            if (items[i].id === id) {
                for (var prop in updates) {
                    items[i][prop] = updates[prop];
                }
                this.saveAll(key, items);
                return items[i];
            }
        }
        return null;
    },

    remove: function (key, id) {
        var items = this.getAll(key);
        var updated = [];
        for (var i = 0; i < items.length; i++) {
            if (items[i].id !== id) {
                updated.push(items[i]);
            }
        }
        this.saveAll(key, updated);
        return updated;
    },

    getById: function (key, id) {
        var items = this.getAll(key);
        for (var i = 0; i < items.length; i++) {
            if (items[i].id === id) {
                return items[i];
            }
        }
        return null;
    }
};
