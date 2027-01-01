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

export const formLabel = ({ dosage_form: form, unit }) => DOSAGE_FORMS[form]?.label ?? FORMS[unit] ?? unit;

/** "Gastro-resistant capsule, Losec": tells apart products with one name and strength (MED-19). */
export function productDetails(medicine) {
  const form = DOSAGE_FORMS[medicine.dosage_form];
  const isUsualUnit = !form || form.units[0] === medicine.unit;
  return [formLabel(medicine) + (isUsualUnit ? '' : ` (${medicine.unit})`), medicine.product_name].filter(Boolean).join(', ');
}
