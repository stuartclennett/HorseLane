import fs from 'node:fs';import path from 'node:path';
// Private test mailbox only. A suppressed request must never reuse an older code.
export const deliveryFiles=directory=>new Set(fs.readdirSync(directory).filter(f=>f.endsWith('.json')));
export function freshGuestCode(directory,before,email){
 const messages=[...deliveryFiles(directory)].filter(f=>!before.has(f)).map(f=>JSON.parse(fs.readFileSync(path.join(directory,f),'utf8'))).filter(m=>m.purpose==='booking-guest'&&m.recipient===email&&typeof m.code==='string');
 if(messages.length!==1)throw Error('No unique fresh synthetic guest delivery. Respect the configured issue window; no older code was used.');
 return messages[0].code;
}
