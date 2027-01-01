import api from '@/services/api';

function fileForm(file) {
  const form = new FormData();
  form.append('file', file);
  return form;
}

export const patientService = {
  search: (filters) => api.post('/patients/search', filters),
  exportFile: (payload) => api.post('/patients/export', payload, { responseType: 'blob' }),
  importTemplate: () => api.get('/patients/import/template', { responseType: 'blob' }),
  checkImport: (file) => api.post('/patients/import/check', fileForm(file)),
  importFile: (file) => api.post('/patients/import', fileForm(file)),
  add: (payload) => api.post('/patients', payload),
  get: (id) => api.get(`/patients/${id}`),
  update: (id, payload) => api.patch(`/patients/${id}`, payload),
  deactivate: (id) => api.post(`/patients/${id}/deactivate`),
  activate: (id) => api.post(`/patients/${id}/activate`),
  changes: (id, page) => api.get(`/patients/${id}/changes`, { params: { page } }),
  addAddress: (id, payload) => api.post(`/patients/${id}/addresses`, payload),
  updateAddress: (id, addressId, payload) => api.patch(`/patients/${id}/addresses/${addressId}`, payload),
  removeAddress: (id, addressId) => api.delete(`/patients/${id}/addresses/${addressId}`),
  link: (id, otherId) => api.post(`/patients/${id}/link`, { other_patient_id: otherId }),
  undoLink: (id) => api.delete(`/patients/${id}/link`),
  markNotDuplicate: (id, otherId) => api.post(`/patients/${id}/not-duplicate`, { other_patient_id: otherId }),
};

export const gpSurgeryService = {
  all: () => api.get('/gp-surgeries'),
  add: (payload) => api.post('/gp-surgeries', payload),
  update: (id, payload) => api.patch(`/gp-surgeries/${id}`, payload),
  addGp: (id, payload) => api.post(`/gp-surgeries/${id}/gps`, payload),
  updateGp: (id, payload) => api.patch(`/gps/${id}`, payload),
};
