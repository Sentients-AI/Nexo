export interface StoreQuote {
    shop: string;
    goods: number;
    fee: number | null;
    lines: { title: string; sku: string; qty: number; price: number }[];
}

export async function submitDemo(path: string, data: object): Promise<string> {
    const token = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
    if (!token) throw new Error('Session expired');
    const response = await fetch(path, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token.slice('XSRF-TOKEN='.length)),
        },
        body: JSON.stringify(data),
    });
    if (!response.ok) throw new Error('Review required');
    return (await response.json()).id;
}
