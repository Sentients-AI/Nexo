// Index only packaged catalogue assets. Titles and external URLs never become image sources.
const assets = import.meta.glob<string>('/resources/images/products/*/*.webp', {
    eager: true,
    query: '?url',
    import: 'default',
});

const photos = new Map<string, string[]>();
for (const path of Object.keys(assets).sort()) {
    const id = path.split('/').at(-2);
    const url = assets[path];
    if (!id || !url) continue;
    const group = photos.get(id) ?? [];
    group.push(url);
    photos.set(id, group);
}

export function productPhotos(publicId?: string): readonly string[] {
    return photos.get(publicId ?? '') ?? [];
}

export function productIdFromHref(href: string): string | undefined {
    return href.match(/\/products\/([A-Za-z0-9]+)\/?(?:[?#].*)?$/)?.[1];
}
