// Exercise the actual inquiry message/payload builders with and without the date control.
import fs from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
const source = fs.readFileSync(new URL('../wp-content/plugins/hks-core/assets/js/inquiry.js', import.meta.url), 'utf8');
class FormDataFixture { constructor(form) { this.values = form.values; } get(key) { return this.values[key] ?? null; } getAll(key) { return this.values[key] ?? []; } }
const context = vm.createContext({ FormData: FormDataFixture, api: {}, document: { querySelectorAll: () => [] } });
vm.runInContext(source.replace("document.querySelectorAll('[data-hks-inquiry]').forEach(init);", 'Object.assign(api, { buildMessage, formPayload });'), context);
const form = { elements: {}, values: { name: 'Fixture Traveller', phone: '0712345678', email: 'fixture@example.test', travelers: '2', tour_id: '1', campaign_id: '2' } };
const root = { dataset: { pageType: 'campaign' } };
const message = context.api.buildMessage(form, 'Christmas Coast Holiday', 'HKS-000001', { pageType: 'campaign', christmasCoast: true });
assert(!message.includes('Preferred travel date'));
assert(message.includes('full holiday cost') && message.includes('advance booking payment'));
assert(!('preferred_date' in context.api.formPayload(form, root, {})));
form.elements.preferred_date = {};
form.values.preferred_date = '25-12-2026';
const normal = context.api.buildMessage(form, 'Normal Tour', 'HKS-000002', { pageType: 'tour' });
assert(normal.includes('Preferred travel date: 25-12-2026.'));
assert(!normal.includes('Christmas coast advance saver'));
assert.equal(context.api.formPayload(form, root, {}).preferred_date, '25-12-2026');
assert(!message.includes('utm_') && !message.includes('254712965131'));
console.log('Christmas Campaign: 7 message and payload checks passed.');

const family = { elements: { adults: { value: '2' }, children: { value: '1' }, family_activities: { value: 'Beach games for the kids' } }, values: { ...form.values, adults: '2', children: '1', family_activities: 'Beach games for the kids' } };
delete family.values.travelers;
const familyRoot = { dataset: { pageType: 'campaign', hksChristmasCoast: 'true' } };
const familyMessage = context.api.buildMessage(family, 'Coast', 'HKS-000003', { christmasCoast: true });
assert(familyMessage.includes('Adults: 2.') && familyMessage.includes('Children: 1.'));
assert(familyMessage.includes('Family activities: Beach games for the kids.'));
assert(!familyMessage.includes('Travelers:') && familyMessage.split('Adults:').length === 2);
const familyPayload = context.api.formPayload(family, familyRoot, {});
assert.equal(familyPayload.travelers, 3);
assert.equal(familyPayload.children, 1);
assert.equal(familyPayload.family_activities, 'Beach games for the kids');
family.values.children = '0'; family.elements.children.value = '0';
assert.equal(context.api.formPayload(family, familyRoot, {}).children, 0);
assert.equal(context.api.formPayload(family, familyRoot, {}).travelers, 2);
assert(context.api.buildMessage(family, 'Coast', 'HKS-000003', { christmasCoast: true }).includes('Children: 0.'));
family.values.family_activities = ''; family.elements.family_activities.value = '';
assert(!context.api.buildMessage(family, 'Coast', 'HKS-000003', { christmasCoast: true }).includes('Family activities:'));
family.values.family_activities = 'x'.repeat(400);
assert.equal(context.api.formPayload(family, familyRoot, {}).family_activities.length, 300);
assert(normal.includes('Travelers: 2.') && !normal.includes('Children (under 13)'));
assert(!('family_activities' in context.api.formPayload(form, root, {})));
console.log('Christmas family intake: 13 message and payload checks passed.');

for (const [fixture, fixtureRoot, messageContext] of [
 [form, root, { pageType: 'tour' }],
 [family, familyRoot, { christmasCoast: true }],
]) {
 fixture.elements.children = { value: '2' };
 fixture.values.children = '2';
 fixture.values['child_ages[]'] = ['0', '17'];
 const childMessage = context.api.buildMessage(fixture, 'Family Trip', 'HKS-000004', messageContext);
 assert(childMessage.includes('Children: 2.') && childMessage.includes('Children’s ages on departure: 0, 17.'));
 assert.equal(childMessage.split('Children:').length, 2);
 assert(!childMessage.includes('under 13'));
 assert.equal(JSON.stringify(context.api.formPayload(fixture, fixtureRoot, {}).child_ages), '["0","17"]');
 fixture.values.children = '';
 fixture.elements.children.value = '';
 fixture.values['child_ages[]'] = [];
 const withoutChildren = context.api.buildMessage(fixture, 'Family Trip', 'HKS-000004', messageContext);
 assert(!withoutChildren.includes('Children:') && !withoutChildren.includes('Children’s ages'));
 assert.equal(context.api.formPayload(fixture, fixtureRoot, {}).children, '');
 assert.equal(JSON.stringify(context.api.formPayload(fixture, fixtureRoot, {}).child_ages), '[]');
}
console.log('Global child message and payload checks passed, including infants and teenagers.');
