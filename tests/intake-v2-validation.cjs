const assert=require('node:assert/strict');
const {normalizePhone,validate}=require('../js/formulario-v2.js');
const cases=[['300 123 4567','+573001234567'],['+57 300 123 4567','+573001234567'],['+1 (202) 555-0123','+12025550123'],['',null],['+57 300',null],['abc1234567',null],['1234567890123456',null],['+0123456789',null]];
for(const [raw,expected] of cases) assert.equal(normalizePhone(raw),expected,raw);
assert.deepEqual(validate('Prueba Sintetica','+12025550123',true).issues,{});
assert.deepEqual(Object.keys(validate('','',false).issues),['nombre','telefono','consentimiento']);
assert.equal(validate('Prueba 123','+12025550123',true).issues.nombre,'Escribe un nombre válido de 3 a 100 caracteres.');
console.log('PASS: 11 pruebas de validación JS');
