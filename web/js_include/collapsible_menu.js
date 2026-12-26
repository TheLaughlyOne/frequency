var expanded_menus = {};
function collapse_check(parent, expanded) {
    if (expanded == true) {
        expanded = false;

        parent.innerHTML = '';
        event.target.innerText = "Expand";

        return;
    }
    expanded = true;
    event.target.innerText = "Collapse";
    return expanded;
}