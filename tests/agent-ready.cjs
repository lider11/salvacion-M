'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '..');
const read = f => fs.readFileSync(path.join(root, f), 'utf8');
const home = read('index.html');
const info = JSON.parse(read('agent-info.json'));
const graph = JSON.parse(home.match(/<script type="application\/ld\+json">([\s\S]+?)<\/script>/)[1]);
const nodes = graph['@graph'];
const org = nodes.find(n => n['@type'] === 'Organization');
assert.equal(org.name, 'Salvación M');
assert.equal(org.telephone, info.contact.telephone);
assert.deepEqual(org.sameAs, info.organization.sameAs);
assert.ok(org.sameAs.includes('https://www.facebook.com/profile.php?id=61596595019422'));
for (const type of ['Organization', 'WebSite', 'WebPage', 'OfferCatalog']) assert.ok(nodes.some(n => n['@type'] === type));
assert.deepEqual(nodes.find(n => n['@type'] === 'OfferCatalog').itemListElement.map(n => n.itemOffered.name), info.services.map(s => s.name));
assert.match(home, /href="\.\/about\.html"/);
assert.match(home, /href="\.\/contact\.html"/);
assert.match(home, /href="\.\/privacidad\.html"/);
for (const f of ['about.html', 'contact.html']) {
    assert.match(read(f), /rel="canonical"/);
    assert.equal(JSON.parse(read(f).match(/<script type="application\/ld\+json">([\s\S]+?)<\/script>/)[1])['@type'], f === 'about.html' ? 'AboutPage' : 'ContactPage');
}
const sm = read('sitemap.xml');
assert.equal((sm.match(/<url>/g) || []).length, 3);
assert.equal((sm.match(/<lastmod>2026-12-26<\/lastmod>/g) || []).length, 3);
assert.match(read('robots.txt'), /Content-Signal: search=yes, ai-input=yes, ai-train=no/);
assert.match(read('robots.txt'), /Disallow: \/crm\//);
assert.match(read('privacidad.html'), /noindex, nofollow/);
assert.doesNotMatch(sm, /privacidad\.html/);
assert.match(read('llms.txt'), /https:\/\/salvacionm\.site\/index\.md/);
assert.match(read('index.md'), /info@salvacionm\.site/);
const card = JSON.parse(read('.well-known/mcp/server-card.json'));
assert.equal(card.transport.endpoint, 'https://salvacionm.site/mcp');
assert.equal(card.serverInfo.version, '1.0.0');
assert.equal(card.capabilities.tools.listChanged, false);
assert.match(home, /js\/webmcp\.js/);
const config = read('backend/agent-ready.htaccess');
assert.match(config, /RewriteRule \^mcp\/\?\$ mcp\.php/);
assert.match(config, /Header always merge Vary "Accept"/);
assert.match(config, /Header always merge Link/);

async function browserTest(flavor) {
    const registered = [];
    const ctx = { registerTool: tool => { registered.push(tool); return flavor === 'modern' ? Promise.resolve() : undefined; } };
    const doc = { baseURI: 'https://salvacionm.site/' };
    const navigator = {};
    if (flavor === 'modern') doc.modelContext = ctx; else if (flavor === 'legacy') navigator.modelContext = ctx;
    let requests = 0;
    vm.runInNewContext(read('js/webmcp.js'), {
        document: doc, navigator, URL, console,
        fetch: async (url, opts) => {
            requests++;
            assert.equal(url.href, 'https://salvacionm.site/agent-info.json');
            assert.equal(opts.credentials, 'omit');
            return { ok: true, json: async () => info };
        }
    });
    if (flavor === 'absent') { assert.equal(registered.length, 0); return; }
    assert.equal(registered.length, 3);
    const names = registered.map(x => x.name);
    assert.deepEqual(names, ['get_organization', 'list_services', 'get_contact_and_process']);
    for (const tool of registered) {
        assert.equal(tool.inputSchema.additionalProperties, false);
        assert.equal(tool.annotations.readOnlyHint, true);
        assert.ok(Object.keys(await tool.execute({})).length > 0);
        assert.ok((await tool.execute({ unexpected: 'ficticio' })).error);
    }
    assert.equal(requests, 1);
    assert.equal((await registered[1].execute()).services.length, 6);
}
(async () => {
    await browserTest('modern');
    await browserTest('legacy');
    await browserTest('absent');
    console.log('PASS: JSON-LD, entity, sameAs, pages, sitemap, robots, card, headers config, WebMCP modern/legacy/unsupported and input restrictions');
})().catch(error => { console.error(error); process.exitCode = 1; });
