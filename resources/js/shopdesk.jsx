import { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    ArrowDownRight, ArrowLeft, ArrowRight, Boxes, ChevronLeft, ChevronRight, CircleAlert,
    CircleDollarSign, Image, Package, Pencil, Plus, ShoppingBag, Store, Trash2, Users, X,
} from 'lucide-react';
import {
    api, capitalize, date, errorMessage, fieldValue, getChoices, money, navigation,
    number, orderLabel, sections,
} from './commerce';
import '../css/shopdesk.css';

function Shell({ path, children }) {
    const current = navigation.find(link => link.path === path);

    return (
        <div className="shell">
            <aside className="sidebar">
                <a className="brand" href="/">
                    <span className="brand-mark"><Store size={21} strokeWidth={2} /></span>
                    <span>Shopdesk</span>
                </a>
                <nav aria-label="Main navigation">
                    {navigation.map(({ path: itemPath, label, icon: Icon }) => (
                        <a key={label} href={'/' + itemPath} aria-current={itemPath === path ? 'page' : undefined}>
                            <Icon size={18} /> <span>{label}</span>
                        </a>
                    ))}
                </nav>
            </aside>
            <div className="workspace">
                <header className="topbar">
                    <span>Store management</span><ChevronRight size={14} /><strong>{current.label}</strong>
                </header>
                <main className="main">{children}</main>
            </div>
        </div>
    );
}

function PageHeader({ title, description, children }) {
    return (
        <div className="page-header">
            <div><h1>{title}</h1><p>{description}</p></div>
            {children}
        </div>
    );
}

function Status({ value }) {
    return <span className={'status ' + value}><span />{capitalize(value)}</span>;
}

function Notice({ children, onRetry }) {
    return (
        <div className="notice" role="alert">
            <CircleAlert size={18} /><span>{children}</span>
            {onRetry && <button className="text-button" type="button" onClick={onRetry}>Try again</button>}
        </div>
    );
}

function useApi(path, page, refresh) {
    const [state, setState] = useState({ loading: true });
    useEffect(() => {
        const controller = new AbortController();
        setState(previous => ({ ...previous, loading: true, error: null }));
        api.get('/' + path, { params: page ? { page } : {}, signal: controller.signal })
            .then(({ data }) => setState({ loading: false, data }))
            .catch(error => {
                if (!controller.signal.aborted) setState({ loading: false, error: errorMessage(error) });
            });
        return () => controller.abort();
    }, [path, page, refresh]);

    return state;
}

const stats = [
    { key: 'total_revenue', label: 'Total revenue', icon: CircleDollarSign, color: 'green', format: money },
    { key: 'total_orders', label: 'Orders', icon: ShoppingBag, color: 'violet' },
    { key: 'total_products', label: 'Products', icon: Package, color: 'blue' },
    { key: 'total_users', label: 'Customers', icon: Users, color: 'amber' },
    { key: 'total_categories', label: 'Categories', icon: Boxes, color: 'rose' },
];

function Dashboard() {
    const [refresh, setRefresh] = useState(0);
    const { data: response, error, loading } = useApi('dashboard', null, refresh);
    const data = response?.data;

    return (
        <>
            <PageHeader title="Overview" description="Track store activity and manage your catalog and orders.">
                <a className="button primary" href="/orders"><ShoppingBag size={17} /> Manage orders</a>
            </PageHeader>
            {error && <Notice onRetry={() => setRefresh(refresh + 1)}>{error}</Notice>}
            <div className="stats" aria-busy={loading}>
                {stats.map(({ key, label, icon: Icon, color, format = number }) => (
                    <section className="stat" key={key}>
                        <span className={'stat-icon ' + color}><Icon size={21} /></span>
                        <div className="stat-label">{label}</div>
                        <div className="stat-value">{data ? format(data[key]) : '—'}</div>
                    </section>
                ))}
            </div>
            <div className="dashboard-grid">
                <section className="panel">
                    <div className="panel-heading">
                        <div><h2>Recent orders</h2><p>The five most recently placed orders.</p></div>
                        <a className="text-button" href="/orders">View all <ArrowRight size={15} /></a>
                    </div>
                    <div className="table-scroll">
                        <table>
                            <thead><tr>{['Order', 'Customer', 'Date', 'Status', 'Total'].map(label => <th key={label} scope="col">{label}</th>)}</tr></thead>
                            <tbody>
                                {data?.latest_orders.map(order => (
                                    <tr key={order.id}>
                                        <td className="strong">{orderLabel(order.id)}</td>
                                        <td>{order.customer_name}</td>
                                        <td>{date(order.created_at)}</td>
                                        <td><Status value={order.status} /></td>
                                        <td className="strong amount">{money(order.total)}</td>
                                    </tr>
                                ))}
                                {!data?.latest_orders.length && (
                                    <tr><td colSpan="5" className="empty">
                                        {loading ? 'Loading orders…' : error ? 'Orders are unavailable.' : 'No orders yet.'}
                                    </td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
                <section className="panel quick-panel">
                    <div className="panel-heading"><div><h2>Manage your store</h2><p>Jump to a section.</p></div></div>
                    <div className="quick-links">
                        {[
                            ['products', 'Products', 'Update prices and stock', Package, 'blue'],
                            ['categories', 'Categories', 'Organize your catalog', Boxes, 'rose'],
                            ['users', 'Customers', 'Manage customer details', Users, 'amber'],
                        ].map(([path, title, description, Icon, color]) => (
                            <a href={'/' + path} key={path}>
                                <span className={'quick-icon ' + color}><Icon size={18} /></span>
                                <span className="quick-label"><strong>{title}</strong><small>{description}</small></span>
                                <ArrowDownRight className="quick-arrow" size={17} />
                            </a>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

function RecordTable({ config, rows, loading, error, onEdit, onDelete }) {
    return (
        <div className="table-scroll">
            <table aria-busy={loading}>
                <thead>
                    <tr>{config.headers.map(label => <th key={label} scope="col">{label}</th>)}<th scope="col" className="actions">Actions</th></tr>
                </thead>
                <tbody>
                    {rows.map(row => (
                        <tr key={row.id}>
                            {config.cells(row).map((value, index) => (
                                <td key={index} className={index === 0 ? 'strong' : undefined}>
                                    {index === 0 && config.thumbnails ? (
                                        <div className="with-image">
                                            <span className="thumbnail">{row.image_url ? <img alt="" src={row.image_url} /> : <Image size={16} />}</span>
                                            {value}
                                        </div>
                                    ) : index === config.statusIndex ? <Status value={value} /> : value}
                                </td>
                            ))}
                            <td className="actions">
                                <button className="icon-button" title={'Edit ' + config.singular} aria-label={'Edit ' + config.singular + ' ' + row.id} onClick={() => onEdit(row)}><Pencil size={16} /></button>
                                <button className="icon-button destructive" title={'Delete ' + config.singular} aria-label={'Delete ' + config.singular + ' ' + row.id} onClick={() => onDelete(row)}><Trash2 size={16} /></button>
                            </td>
                        </tr>
                    ))}
                    {!rows.length && <tr><td className="empty" colSpan={config.headers.length + 1}>
                        {loading ? 'Loading records…' : error ? 'Records are unavailable.' : 'No records to display.'}
                    </td></tr>}
                </tbody>
            </table>
        </div>
    );
}

function Listing({ path }) {
    const config = sections[path];
    const [page, setPage] = useState(1);
    const [refresh, setRefresh] = useState(0);
    const [editor, setEditor] = useState(null);
    const [deleting, setDeleting] = useState(null);
    const [message, setMessage] = useState('');
    const { data, error, loading } = useApi(path, page, refresh);
    const meta = data?.meta;

    function onSaved() {
        setMessage(editor.record ? 'Changes saved.' : capitalize(config.singular) + ' created.');
        if (!editor.record) setPage(1);
        setEditor(null);
        setRefresh(refresh + 1);
    }

    function onDeleted() {
        setMessage(capitalize(config.singular) + ' deleted.');
        if (page > 1 && data?.data.length === 1) setPage(page - 1);
        setDeleting(null);
        setRefresh(refresh + 1);
    }

    return (
        <>
            <PageHeader title={config.title} description={config.description}>
                <button className="button primary" onClick={() => setEditor({})}><Plus size={18} /> Add {config.singular}</button>
            </PageHeader>
            {message && <div className="success" role="status">{message}<button className="icon-button" aria-label="Dismiss message" onClick={() => setMessage('')}><X size={16} /></button></div>}
            {error && <Notice onRetry={() => setRefresh(refresh + 1)}>{error}</Notice>}
            <section className="panel listing">
                <RecordTable config={config} rows={data?.data ?? []} loading={loading} error={error}
                    onEdit={record => setEditor({ record })} onDelete={setDeleting} />
                {meta && meta.total > 0 && (
                    <div className="pagination">
                        <span>{meta.from}–{meta.to} of {number(meta.total)}</span>
                        <div>
                            <button className="icon-button" aria-label="Previous page" disabled={loading || page === 1} onClick={() => setPage(page - 1)}><ChevronLeft size={18} /></button>
                            <span>Page {page} of {meta.last_page}</span>
                            <button className="icon-button" aria-label="Next page" disabled={loading || page >= meta.last_page} onClick={() => setPage(page + 1)}><ChevronRight size={18} /></button>
                        </div>
                    </div>
                )}
            </section>
            {editor && <Editor path={path} config={config} record={editor.record} onClose={() => setEditor(null)} onSaved={onSaved} />}
            {deleting && <DeleteDialog path={path} config={config} record={deleting} onClose={() => setDeleting(null)} onDeleted={onDeleted} />}
        </>
    );
}

function Modal({ title, onClose, busy, children }) {
    const dialog = useRef(null);
    useEffect(() => { dialog.current.showModal(); }, []);

    return (
        <dialog ref={dialog} aria-labelledby="modal-title" onCancel={event => { event.preventDefault(); if (!busy) onClose(); }}>
            <div className="dialog-heading">
                <h2 id="modal-title">{title}</h2>
                <button className="icon-button" aria-label="Close dialog" disabled={busy} onClick={onClose}><X size={20} /></button>
            </div>
            {children}
        </dialog>
    );
}

function Editor({ path, config, record, onClose, onSaved }) {
    const [values, setValues] = useState(() => Object.fromEntries(config.fields.map(field => [field.name, fieldValue(record, field)])));
    const [choices, setChoices] = useState({});
    const [choicesError, setChoicesError] = useState(null);
    const [choicesAttempt, setChoicesAttempt] = useState(0);
    const [image, setImage] = useState(null);
    const [error, setError] = useState(null);
    const [errors, setErrors] = useState({});
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const controller = new AbortController();
        const relations = config.fields.filter(field => field.relation).map(field => field.relation);
        Promise.all(relations.map(async relation => [relation, await getChoices(relation, controller.signal)]))
            .then(entries => setChoices(Object.fromEntries(entries)))
            .catch(error => {
                if (!controller.signal.aborted) setChoicesError(errorMessage(error));
            });
        return () => controller.abort();
    }, [config, choicesAttempt]);

    const hasPendingChoices = config.fields.some(field => field.relation && !choices[field.relation]);

    async function submit(event) {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setErrors({});
        const body = {};
        for (const field of config.fields) {
            const value = values[field.name];
            if (field.type === 'file') continue;
            if (record && value === fieldValue(record, field)) continue;
            if ((field.name === 'password' || field.name === 'unit_price') && !value) continue;
            body[field.name] = value === '' ? null : value;
        }
        const url = '/' + path + (record ? '/' + record.id : '');

        try {
            if (image) {
                const form = new FormData();
                Object.entries(body).forEach(([key, value]) => form.append(key, value ?? ''));
                form.append('image', image);
                if (record) form.append('_method', 'PATCH');
                await api.post(url, form);
            } else if (record) {
                await api.patch(url, body);
            } else {
                await api.post(url, body);
            }
            onSaved();
        } catch (exception) {
            const validation = exception.response?.data?.errors;
            if (validation) setErrors(validation);
            else setError(errorMessage(exception));
        } finally {
            setBusy(false);
        }
    }

    return (
        <Modal title={(record ? 'Edit ' : 'Add ') + config.singular} onClose={onClose} busy={busy}>
            <form onSubmit={submit}>
                <div className="dialog-body">
                    {error && <Notice>{error}</Notice>}
                    {choicesError && <Notice onRetry={() => { setChoicesError(null); setChoicesAttempt(choicesAttempt + 1); }}>{choicesError}</Notice>}
                    {config.fields.map(field => (
                        <EditorField key={field.name} field={field} record={record} value={values[field.name]} error={errors[field.name]?.[0]}
                            onChange={value => setValues({ ...values, [field.name]: value })} choices={choices[field.relation]} onImage={setImage} busy={busy} />
                    ))}
                    {path === 'orders' && record && (
                        <div className="order-preview">
                            <h3>Order items</h3>
                            {record.items.length ? (
                                <ul>{record.items.map(item => <li key={item.id}><span>{item.product.name} × {item.quantity}</span><strong>{money(item.line_total)}</strong></li>)}</ul>
                            ) : <p>This order has no items yet.</p>}
                            <a href="/order-items" className="text-button">Manage order items <ArrowRight size={15} /></a>
                        </div>
                    )}
                </div>
                <div className="dialog-footer">
                    <button className="button secondary" type="button" onClick={onClose} disabled={busy}>Cancel</button>
                    <button className="button primary" type="submit" disabled={busy || hasPendingChoices}>{busy ? 'Saving…' : 'Save ' + config.singular}</button>
                </div>
            </form>
        </Modal>
    );
}

function EditorField({ field, record, value, error, onChange, choices, onImage, busy }) {
    const { name, label, type = 'text', min, max, minLength, maxLength, step } = field;
    const required = field.required === true || (field.required === 'create' && !record);
    const hint = field.hint || (type === 'password' && record ? 'Leave blank to keep the current password.' : null);
    const options = choices || field.choices?.map(option => ({ value: option, label: capitalize(option) }));
    const props = {
        id: name, name, value, required, disabled: busy,
        'aria-invalid': Boolean(error), 'aria-describedby': error || hint ? name + '-help' : undefined,
        onChange: event => onChange(event.target.value),
    };

    return (
        <div className="field">
            <label htmlFor={name}>{label}{required && <span aria-hidden="true"> *</span>}</label>
            {type === 'select' ? (
                <select {...props} disabled={busy || !options}>
                    <option value="">{options ? 'Select ' + label.toLowerCase() : 'Loading options…'}</option>
                    {options?.map(item => <option key={item.value} value={item.value}>{item.label}</option>)}
                </select>
            ) : type === 'textarea' ? (
                <textarea {...props} rows={3} maxLength={maxLength} />
            ) : type === 'file' ? (
                <>
                    {record?.image_url && <img className="current-image" src={record.image_url} alt="Current image" />}
                    <input id={name} type="file" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp"
                        disabled={busy} aria-invalid={Boolean(error)} aria-describedby={name + '-help'}
                        onChange={event => onImage(event.target.files[0] ?? null)} />
                    {!error && <small id={name + '-help'}>Choose an image up to 2 MB.{record?.image_url && ' Leave blank to keep the current image.'}</small>}
                </>
            ) : (
                <input {...props} type={type} min={min} max={max} minLength={minLength} maxLength={maxLength} step={step}
                    autoComplete={type === 'password' ? 'new-password' : undefined} />
            )}
            {(error || hint) && <small id={name + '-help'} className={error ? 'field-error' : undefined}>{error || hint}</small>}
        </div>
    );
}

function DeleteDialog({ path, config, record, onClose, onDeleted }) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    async function remove() {
        setBusy(true);
        setError(null);
        try {
            await api.delete('/' + path + '/' + record.id);
            onDeleted();
        } catch (exception) {
            setError(errorMessage(exception));
        } finally {
            setBusy(false);
        }
    }

    const label = record.name || (path === 'orders' ? orderLabel(record.id) : record.product.name);

    return (
        <Modal title={'Delete ' + config.singular} onClose={onClose} busy={busy}>
            <div className="dialog-body">
                {error && <Notice>{error}</Notice>}
                <p>Delete <strong>{label}</strong>?{path === 'orders' && ' Its order items will also be deleted.'}</p>
            </div>
            <div className="dialog-footer">
                <button className="button secondary" onClick={onClose} disabled={busy}><ArrowLeft size={16} /> Cancel</button>
                <button className="button danger" onClick={remove} disabled={busy}>{busy ? 'Deleting…' : 'Delete ' + config.singular}</button>
            </div>
        </Modal>
    );
}

const path = window.location.pathname.replace(/^\/|\/$/g, '');
createRoot(document.getElementById('app')).render(
    <Shell path={path}>{path ? <Listing path={path} /> : <Dashboard />}</Shell>,
);
