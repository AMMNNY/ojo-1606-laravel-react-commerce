import axios from 'axios';
import { Boxes, LayoutDashboard, ListOrdered, Package, ShoppingBag, Users } from 'lucide-react';

export const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

export const navigation = [
    { path: '', label: 'Overview', icon: LayoutDashboard },
    { path: 'orders', label: 'Orders', icon: ShoppingBag },
    { path: 'order-items', label: 'Order items', icon: ListOrdered },
    { path: 'products', label: 'Products', icon: Package },
    { path: 'categories', label: 'Categories', icon: Boxes },
    { path: 'users', label: 'Customers', icon: Users },
];

const id = (name, label, relation) => ({ name, label, relation, type: 'select', required: true });
const name = { name: 'name', label: 'Name', required: true, maxLength: 255 };
const description = { name: 'description', label: 'Description', type: 'textarea', maxLength: 5000 };
const image = { name: 'image', label: 'Image', type: 'file' };
const price = { name: 'price', label: 'Price (USD)', type: 'number', min: 0, max: 999999.99, step: '0.01', required: true };

export const sections = {
    users: {
        title: 'Customers',
        singular: 'customer',
        description: 'Create and update the customers who place orders.',
        headers: ['Customer', 'Email address', 'Added'],
        fields: [
            name,
            { name: 'email', label: 'Email address', type: 'email', required: true, maxLength: 255 },
            { name: 'password', label: 'Password', type: 'password', required: 'create', minLength: 8, maxLength: 72 },
        ],
        cells: row => [row.name, row.email, date(row.created_at)],
    },
    categories: {
        title: 'Categories',
        singular: 'category',
        description: 'Group products and manage category images.',
        headers: ['Category', 'Description', 'Added'],
        fields: [name, description, image],
        cells: row => [row.name, row.description || '—', date(row.created_at)],
        thumbnails: true,
    },
    products: {
        title: 'Products',
        singular: 'product',
        description: 'Manage listings, category assignments, prices, and stock.',
        headers: ['Product', 'Category', 'Price', 'In stock'],
        fields: [name, id('category_id', 'Category', 'categories'), price,
            { name: 'stock', label: 'Stock', type: 'number', min: 0, max: 1000000, step: '1', initial: 0 },
            description, image],
        cells: row => [row.name, row.category.name, money(row.price), row.stock],
        thumbnails: true,
    },
    orders: {
        title: 'Orders',
        singular: 'order',
        description: 'Review customer orders and update their status.',
        headers: ['Order', 'Customer', 'Date', 'Status', 'Total'],
        fields: [
            id('user_id', 'Customer', 'users'),
            { name: 'status', label: 'Status', type: 'select', choices: ['pending', 'processing', 'completed', 'cancelled'], initial: 'pending', required: true },
        ],
        cells: row => [orderLabel(row.id), row.customer.name, date(row.created_at), row.status, money(row.total)],
        statusIndex: 3,
    },
    'order-items': {
        title: 'Order items',
        singular: 'order item',
        description: 'Add products to orders and manage quantities and unit prices.',
        headers: ['Product', 'Order', 'Quantity', 'Unit price', 'Line total'],
        fields: [
            id('order_id', 'Order', 'orders'),
            id('product_id', 'Product', 'products'),
            { name: 'quantity', label: 'Quantity', type: 'number', min: 1, max: 1000000, step: '1', initial: 1, required: true },
            { ...price, name: 'unit_price', label: 'Unit price (USD)', required: false, hint: 'Leave blank to use the product’s current price when adding or changing a product.' },
        ],
        cells: row => [row.product.name, orderLabel(row.order_id), row.quantity, money(row.unit_price), money(row.line_total)],
    },
};

export const money = value => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value);
export const number = value => new Intl.NumberFormat('en-US').format(value);
export const date = value => value ? new Intl.DateTimeFormat('en-US', { dateStyle: 'medium' }).format(new Date(value)) : '—';
export const orderLabel = value => '#' + String(value).padStart(4, '0');
export const capitalize = value => value.charAt(0).toUpperCase() + value.slice(1);

export function fieldValue(record, field) {
    const related = { category_id: record?.category?.id, user_id: record?.customer?.id, product_id: record?.product?.id };
    const value = related[field.name] ?? record?.[field.name] ?? field.initial ?? '';

    return String(value);
}

export async function getChoices(relation, signal) {
    const choices = [];
    let page = 1;
    let lastPage;
    do {
        const { data } = await api.get('/' + relation, { params: { page, per_page: 100 }, signal });
        for (const row of data.data) {
            choices.push({
                value: String(row.id),
                label: relation === 'orders' ? orderLabel(row.id) + ' · ' + row.customer.name : row.name,
            });
        }
        lastPage = data.meta.last_page;
        page += 1;
    } while (page <= lastPage);

    return choices;
}

export function errorMessage(error) {
    if (error.response?.status >= 500 || !error.response) {
        return 'The request could not be completed. Check the connection and try again.';
    }
    return error.response.data?.message || 'The request could not be completed.';
}
