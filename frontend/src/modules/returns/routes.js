const inReturns = (permission, title) => ({ section: 'returns', permission, title });

export const returnRoutes = [
  {
    path: 'returns',
    name: 'returns',
    component: () => import('@/modules/returns/pages/ReturnsPage.vue'),
    meta: inReturns('deliveries.view', 'Returns'),
  },
  {
    path: 'returns/:id',
    name: 'return',
    component: () => import('@/modules/returns/pages/ReturnPage.vue'),
    props: true,
    meta: inReturns('deliveries.view', 'Return details'),
  },
  {
    path: 'returns/:id/confirm',
    name: 'return-confirm',
    component: () => import('@/modules/returns/pages/ConfirmReturnPage.vue'),
    props: true,
    meta: inReturns('deliveries.edit', 'Confirm return'),
  },
];
