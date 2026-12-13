import { createRoute, type AnyRoute } from '@tanstack/react-router';
import { HomePage } from './HomePage';

export const homeRoute = (parent: AnyRoute) =>
  createRoute({ getParentRoute: () => parent, path: '/', component: HomePage });
