var editingCatalogueId = null;

function getCatalogueDefaults() {
    return [
        { id: 1, name: "Steamed Fish & Soft Rice", category: "Meal Package", price: 220, tag: "Diabetic-Friendly", status: "In Stock" },
        { id: 2, name: "Vegetable Oats Khichuri", category: "Meal Package", price: 160, tag: "Soft Food", status: "In Stock" },
        { id: 3, name: "Papaya & Chicken Clear Broth", category: "Soup / Broth", price: 140, tag: "Low-Salt", status: "In Stock" },
        { id: 4, name: "Hygiene Essentials Pack", category: "Daily Supplies", price: 350, tag: "General Healthy", status: "In Stock" }
    ];
}

function renderCatalogue() {
    var tbody = document.getElementById("catalogue-body");
    if (!tbody) {
        return;
    }

    var items = CatalogueModel.getAll();
    tbody.innerHTML = "";

    for (var i = 0; i < items.length; i++) {
        var item = items[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td><strong>" + item.name + "</strong></td>" +
            "<td>" + item.category + "</td>" +
            "<td>৳ " + item.price + "</td>" +
            "<td><span class=\"badge badge-info\">" + item.tag + "</span></td>" +
            "<td><span class=\"badge badge-success\">" + item.status + "</span></td>" +
            "<td>" +
                "<button type=\"button\" class=\"btn btn-secondary btn-sm\" onclick=\"editCatalogueItem(" + item.id + ")\">Edit</button> " +
                "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"deleteCatalogueItem(" + item.id + ")\">Delete</button>" +
            "</td>";
        tbody.appendChild(row);
    }
}

function addCatalogueItem() {
    var name = document.getElementById("item_name").value;
    var price = document.getElementById("price").value;
    var category = document.getElementById("category").value;
    var tag = document.getElementById("dietary_tag").value;

    if (name === "" || price === "") {
        alert("Please enter item name and price.");
        return false;
    }

    if (editingCatalogueId !== null) {
        CatalogueModel.update(editingCatalogueId, {
            name: name,
            price: Number(price),
            category: category,
            tag: tag
        });
        editingCatalogueId = null;
        document.getElementById("catalogue-submit").innerText = "Add to Menu";
        alert("Item updated successfully.");
    } else {
        CatalogueModel.create({
            name: name,
            price: Number(price),
            category: category,
            tag: tag,
            status: "In Stock"
        });
        alert("Item added to catalogue successfully.");
    }

    document.getElementById("add-item-form").reset();
    renderCatalogue();
    return false;
}

function editCatalogueItem(id) {
    var items = CatalogueModel.getAll();
    for (var i = 0; i < items.length; i++) {
        if (items[i].id === id) {
            document.getElementById("item_name").value = items[i].name;
            document.getElementById("price").value = items[i].price;
            document.getElementById("category").value = items[i].category;
            document.getElementById("dietary_tag").value = items[i].tag;
            editingCatalogueId = id;
            document.getElementById("catalogue-submit").innerText = "Update Item";
            window.scrollTo(0, 0);
            return;
        }
    }
}

function deleteCatalogueItem(id) {
    if (confirm("Delete this item from catalogue?")) {
        CatalogueModel.remove(id);
        if (editingCatalogueId === id) {
            editingCatalogueId = null;
            document.getElementById("add-item-form").reset();
            document.getElementById("catalogue-submit").innerText = "Add to Menu";
        }
        renderCatalogue();
    }
}

function updateDeliveryStatus(button) {
    alert("Order delivery status updated successfully!");
}

document.addEventListener("DOMContentLoaded", function () {
    var table = document.getElementById("catalogue-table");
    if (table) {
        CatalogueModel.seed(getCatalogueDefaults());
        renderCatalogue();
    }
});
