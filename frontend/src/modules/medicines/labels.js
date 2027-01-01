/** Unit => the form shown for a medicine whose dosage form is not known. */
export const FORMS = {
  tablets: 'Tablet',
  capsules: 'Capsule',
  sachets: 'Sachet',
  inhalers: 'Inhaler',
  patches: 'Patch',
  suppositories: 'Suppository',
  injections: 'Injection',
  packs: 'Pack',
  ml: 'Liquid (ml)',
  g: 'By weight (g)',
};

/** The units that fit, the usual one first. "packs" always fits. The API has the same list. */
export const DOSAGE_FORMS = {
  tablet: { label: 'Tablet', units: ['tablets'] },
  gastro_resistant_tablet: { label: 'Gastro-resistant tablet', units: ['tablets'] },
  modified_release_tablet: { label: 'Modified-release tablet', units: ['tablets'] },
  capsule: { label: 'Capsule', units: ['capsules'] },
  gastro_resistant_capsule: { label: 'Gastro-resistant capsule', units: ['capsules'] },
  modified_release_capsule: { label: 'Modified-release capsule', units: ['capsules'] },
  oral_solution: { label: 'Oral solution', units: ['ml', 'sachets'] },
  oral_suspension: { label: 'Oral suspension', units: ['ml', 'sachets'] },
  powder: { label: 'Powder', units: ['sachets', 'g'] },
  inhaler: { label: 'Inhaler', units: ['inhalers'] },
  patch: { label: 'Patch', units: ['patches'] },
  suppository: { label: 'Suppository', units: ['suppositories'] },
  injection: { label: 'Injection', units: ['injections', 'ml'] },
  cream: { label: 'Cream', units: ['g', 'sachets'] },
  ointment: { label: 'Ointment', units: ['g', 'sachets'] },
  gel: { label: 'Gel', units: ['g', 'sachets'] },
  drops: { label: 'Drops', units: ['ml'] },
  spray: { label: 'Spray', units: ['ml'] },
  other: { label: 'Other', units: [] },
};

const formLabel = ({ dosage_form: form, unit }) => DOSAGE_FORMS[form]?.label ?? FORMS[unit] ?? unit;

/** "Atorvastatin 20 mg tablets": the name on the pack. Old medicines may not have one. */
export const titleOf = ({ name, strength, product_name: product }) => product || `${name} ${strength}`.trim();

/** False for something that is counted in another way than its form says, such as sachets of a cream. */
export const hasUsualUnit = ({ dosage_form: form, unit }) => !DOSAGE_FORMS[form] || DOSAGE_FORMS[form].units[0] === unit;

/** Without letter case and spaces, as in the API. */
const plain = (text) => text.toLowerCase().replace(/\s+/g, '');

/** "Atorvastatin 20 mg tablets", or "Gastro-resistant capsule, Losec". The name on the pack often says the form already. */
function describe(medicine) {
  const { product_name: product } = medicine;
  const form = formLabel(medicine);
  const unit = hasUsualUnit(medicine) ? '' : ` (${medicine.unit})`;
  return product && plain(product).includes(plain(form)) ? product + unit : [form + unit, product].filter(Boolean).join(', ');
}

/** Tells apart the products with one name and strength (MED-19). Only the pack size may differ. */
export function productDetails(medicine, others = []) {
  const text = describe(medicine);
  const isRepeated = others.some((other) => other.id !== medicine.id && describe(other) === text);
  return isRepeated ? `${text}, ${medicine.pack_size ? `pack of ${medicine.pack_size}` : 'no pack size'}` : text;
}
