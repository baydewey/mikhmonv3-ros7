#!/bin/bash
# Build and push mikhmon Docker image
# Usage: ./build-push.sh [registry] [tag]
# Example: ./build-push.sh ghcr.io/username mikhmon:v1.0.0

set -euo pipefail

REGISTRY="${1:-}"
TAG="${2:-latest}"
PROJECT_DIR="/home/wai/docker/mikhmon"
IMAGE_NAME="mikhmon"

cd "$PROJECT_DIR"

# Build image
echo "Building $IMAGE_NAME:$TAG..."
docker build --no-cache -t "$IMAGE_NAME:$TAG" .

# Tag for registry if provided
if [[ -n "$REGISTRY" ]]; then
    FULL_IMAGE="${REGISTRY}/${IMAGE_NAME}:${TAG}"
    echo "Tagging as $FULL_IMAGE..."
    docker tag "$IMAGE_NAME:$TAG" "$FULL_IMAGE"
    
    echo "Pushing to $FULL_IMAGE..."
    docker push "$FULL_IMAGE"
    echo "Pushed: $FULL_IMAGE"
else
    echo "Built locally: $IMAGE_NAME:$TAG"
    echo "To push: $0 <registry> <tag>"
    echo "Example: $0 ghcr.io/username v1.0.0"
fi