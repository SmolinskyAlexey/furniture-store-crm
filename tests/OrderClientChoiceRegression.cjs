// A new order's phone is in a client card with another name: the manager picks the card or a new one,
// and only then is the order sent again (one phone can be a family's).
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function element(tag) {
    return {
        tag, children: [], style: {}, attributes: {}, listeners: {}, textContent: '', value: '',
        appendChild(child) { this.children.push(child); child.parent = this; return child; },
        remove() { this.removed = true; },
        setAttribute(k, v) { this.attributes[k] = v; },
        addEventListener(type, fn) { this.listeners[type] = fn; },
        focus() {},
    };
}

async function save(pick, firstReply = null) {
    const bodies = [];
    let closed = false;
    const inputs = [];
    const form = {
        querySelector: selector => inputs.find(input => selector === 'input[name="' + input.name + '"]') || null,
        appendChild(child) { inputs.push(child); },
    };
    const classes = {add() {}, remove() {}};
    const modal = {querySelector: selector => selector === 'form' ? form : {classList: classes, disabled: false}};
    const body = element('body');
    const notices = [];
    class Data {
        constructor() { this.fields = {client_name: 'Мария'}; for (const input of inputs) this.fields[input.name] = input.value; }
        set(k, v) { this.fields[k] = v; }
    }
    const offer = {status: 'error', code: 'client_choice', can_create: true, error: 'Выберите карточку', choice_key: 'k1',
        clients: [{id: 5, name: '<img src=x onerror=alert(1)>', phone: '0501234567', orders_count: 2, last_order_at: '01.03.2026'}]};
    const context = {
        window: {
            closeUniversalModal: () => { closed = true; },
            validateOrderPaymentDates: () => true,
        },
        document: {getElementById: () => modal, createElement: element, body},
        FormData: Data,
        fetch: async (url, opts) => {
            bodies.push({...opts.body.fields});
            if (bodies.length === 1) {
                const reply = firstReply || offer;
                return {ok: true, headers: {get: () => 'application/json'}, text: async () => JSON.stringify(reply)};
            }
            return {ok: true, json: async () => ({status: 'ok', id: 42})};
        },
        console, showNotification: (...args) => notices.push(args),
    };
    vm.createContext(context);
    vm.runInContext(fs.readFileSync(path.join(__dirname, '../assets/js/features/persistence.js'), 'utf8'), context);
    const saving = context.window.universalHandleObjectCreateOrUpdate('orders', 0);
    await new Promise(resolve => setImmediate(resolve));
    const dialog = body.children[0];
    const buttons = dialog ? dialog.children[0].children.filter(child => child.tag === 'button') : [];
    if (dialog && pick !== undefined) buttons[pick].listeners.click();
    await saving;
    return {bodies, closed, dialog, buttons, inputs, notices};
}

test('the cards are offered as text, and the chosen card is sent with the order', async () => {
    const r = await save(0);
    assert.equal(r.bodies.length, 2);
    assert.equal(r.bodies[0].client_choice, undefined);
    assert.equal(r.bodies[1].client_choice, '5');
    assert.equal(r.bodies[1].client_choice_key, 'k1', 'the answer is sent with the key of the question it answers');
    assert.deepEqual(r.buttons.map(b => b.textContent), [
        '<img src=x onerror=alert(1)>, 0501234567 — заказов: 2, последний 01.03.2026',
        'Создать новую карточку клиента',
        'Отмена',
    ]);
    assert.equal(r.dialog.removed, true);
    assert.deepEqual(r.inputs.map(input => [input.name, input.value]), [['client_choice', '5'], ['client_choice_key', 'k1']],
        'the answer and its key stay in the form for a later attempt');
    assert.equal(r.closed, true);
});

test('a new card can be chosen', async () => {
    const r = await save(1);
    assert.equal(r.bodies[1].client_choice, 'new');
    assert.equal(r.closed, true);
});

test('cancel leaves the order unsaved and the form open', async () => {
    const r = await save(2);
    assert.equal(r.bodies.length, 1);
    assert.equal(r.closed, false);
    assert.equal(r.dialog.removed, true);
});

test('without a name only the cards are offered', async () => {
    const r = await save(2, {status: 'error', code: 'client_choice', can_create: false, error: 'x',
        clients: [{id: 5, name: 'Ольга', phone: '', orders_count: 0, last_order_at: ''}, {id: 6, name: '', phone: '', orders_count: 1, last_order_at: ''}]});
    assert.deepEqual(r.buttons.map(b => b.textContent), ['Ольга — заказов: 0', 'Без имени — заказов: 1', 'Отмена']);
    assert.equal(r.bodies.length, 1);
});
