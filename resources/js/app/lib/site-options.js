const siteAliases = new Map([
    ["san carlos 2nd site", "Center Mall Site"],
    ["san carlos 3rd site", "Dungganon Site"],
    ["san carlos 4th site", "Pantalan Site"],
]);

export function siteLabel(name) {
    const alias = siteAliases.get(name?.trim().toLowerCase());
    return alias ? `${name} - ${alias}` : name;
}

export function siteOptions(sites) {
    return [...sites]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map(({ id, name }) => ({ label: siteLabel(name), value: id }));
}
