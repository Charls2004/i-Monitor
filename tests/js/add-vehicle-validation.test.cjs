const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

const source = readFileSync('resources/views/vehicles/index.blade.php', 'utf8');
const validation = source.match(/function validateRequiredFields\(\) \{[\s\S]*?\n        \}/)[0];

function setup() {
    let focused, scrolled, message, reported, inlineHidden, floater = false;
    const files = new Set();
    const elements = [];
    const context = vm.createContext({
        form: { elements }, clearRequiredFieldErrors() {},
        isFloaterType: () => floater,
        fileFieldComplete: name => files.has(name),
        document: { createElement: () => ({ setAttribute() {} }) },
    });
    vm.runInContext(validation, context);
    function add(name, type = 'text', required = false, value = '') {
        const target = { setAttribute() {}, focus: () => { focused = name; },
            setCustomValidity: value => { message = value; }, reportValidity: () => { reported = name; } };
        const field = {
            querySelector: selector => selector === '.maint-field__label' ? { textContent: name } : target,
            classList: { add() {} }, appendChild: error => { message = error.textContent; inlineHidden = error.hidden; },
            scrollIntoView: () => { scrolled = name; },
        };
        const control = { name, type, required, value, willValidate: type !== 'hidden', validity: { valid: true },
            closest: () => field, ...target };
        elements.push(control);
        return control;
    }
    return { add, files, validate: () => context.validateRequiredFields(),
        message: () => message, reported: () => reported,
        inlineHidden: () => inlineHidden,
        focus: () => focused, scroll: () => scrolled, floater: () => { floater = true; } };
}

test('validation starts at the earliest missing field, including uploads and custom dropdowns', () => {
    const page = setup();
    const fileNo = page.add('file_no', 'text', true);
    page.add('vehicle_image', 'file');
    const vehicleType = page.add('specific_vehicle_type', 'hidden');
    const classification = page.add('classification_model', 'hidden');
    const assignedTo = page.add('assigned_to', 'hidden');
    const color = page.add('color', 'text', true);
    for (const [name, fix] of [
        ['file_no', () => { fileNo.value = '001'; }],
        ['vehicle_image', () => page.files.add('vehicle_image')],
        ['specific_vehicle_type', () => { vehicleType.value = 'Sedan'; }],
        ['classification_model', () => { classification.value = 'Model'; }],
        ['assigned_to', () => { assignedTo.value = 'GSO'; }],
        ['color', () => { color.value = 'White'; }],
    ]) {
        assert.equal(page.validate(), false);
        assert.equal(page.focus(), name);
        assert.equal(page.scroll(), name);
        fix();
    }
    assert.equal(page.validate(), true);
});

test('warnings explain how to fill, select, or upload the missing value', () => {
    for (const [name, type, required, message] of [
        ['color', 'text', true, 'Please fill out this field: color.'],
        ['assigned_to', 'hidden', false, 'Please select assigned_to from the list.'],
        ['vehicle_image', 'file', false, 'Please upload vehicle_image using Take Photo or Upload File.'],
    ]) {
        const page = setup();
        page.add(name, type, required);
        assert.equal(page.validate(), false);
        assert.equal(page.message(), message);
        assert.equal(page.reported(), type === 'file' ? undefined : name);
        assert.equal(page.inlineHidden(), type !== 'file');
    }
});

test('inline warning remains visible when a field cannot show a browser bubble', () => {
    const page = setup();
    const control = page.add('color', 'text', true);
    control.reportValidity = undefined;
    assert.equal(page.validate(), false);
    assert.equal(page.inlineHidden(), false);
    assert.equal(page.reported(), undefined);
    assert.equal(page.message(), 'Please fill out this field: color.');
});

test('floaters skip OR/CR requirements and insurance remains optional', () => {
    const page = setup();
    page.add('or_document', 'file');
    page.add('cr_document', 'file');
    page.add('or_number');
    page.add('registration_issue_date', 'date');
    page.add('insurance_provider');
    page.add('insurance_document', 'file');
    assert.equal(page.validate(), false);
    assert.equal(page.focus(), 'or_document');
    page.floater();
    assert.equal(page.validate(), true);
});

test('native invalid values are still blocked in form order', () => {
    const page = setup();
    const date = page.add('registration_issue_date', 'date', false, 'invalid');
    date.validity.valid = false;
    date.validationMessage = 'Please enter a valid date.';
    page.add('color', 'text', true);
    assert.equal(page.validate(), false);
    assert.equal(page.focus(), 'registration_issue_date');
});
