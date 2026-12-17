import { createRoute, type AnyRoute } from '@tanstack/react-router';
import { SignedInHome } from './SignedInHome';

export const homeRoute = (parent: AnyRoute) =>
  createRoute({ getParentRoute: () => parent, path: '/', component: SignedInHome });
