const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const nodes = {};
function element() {
  return {children: [], append(child) {this.children.push(child)},
    replaceChildren() {this.children = []}, focus() {}, setAttribute() {}};
}
const document = {
  getElementById: id => nodes[id] ??= element(),
  createElement: element, querySelectorAll: () => []
};
const source = fs.readFileSync('public/index.php','utf8').split('<script>')[1].split('</script>')[0];
const context = vm.createContext({document});
vm.runInContext(source,context);
nodes.demo.onclick();
const buttons = () => nodes.play.children.filter(el => el.onclick && !el.disabled);
for (const i of [0,2,1,3,0]) {
  assert.equal(buttons().length,4);
  buttons()[i].onclick();
  assert.equal(buttons().length,1);
  buttons()[0].onclick();
}
assert.equal(nodes.play.children[1].textContent,'4 / 5');
buttons()[0].onclick();
assert.match(nodes.play.children[0].textContent,/Score 0/);
(async () => {
  document.getElementById('topic').value = 'sample';
  const submit = () => nodes.generate.onsubmit({preventDefault() {}});
  context.fetch = async () => ({ok:true,json:async()=>({questions:[]})});
  await submit();
  assert.match(nodes.status.textContent,/Invalid quiz/);
  context.fetch = async () => ({ok:true,json:async()=>({questions:vm.runInContext('demo',context)})});
  await submit();
  assert.equal(nodes.status.textContent,'');
  assert.equal(buttons().length,4);
  console.log('Demo, scoring, retry and mocked response checks passed');
})();
