export const TABS = { '': 'All', to_pack: 'To pack', ready: 'Ready', out_for_delivery: 'Out for delivery', delivered: 'Delivered' };
export const STATUSES = { to_pack: 'To pack', ready: 'Ready', out_for_delivery: 'Out for delivery', failed: 'Failed', delivered: 'Delivered' };

/** The page that packs an order. It goes back to the order, or to the list. */
export const packLink = (orderId, fromOrder = false) => ({
  name: 'package-add',
  params: { orderId },
  query: fromOrder ? { from: 'order' } : {},
});

export const deliveryLink = ({ id, patient, order }) => ({ name: 'delivery-add', query: { patient: patient.id, order: order.id, package: id } });
