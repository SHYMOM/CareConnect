var AppointmentModel = {
    key: "appointments",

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
    }
};
